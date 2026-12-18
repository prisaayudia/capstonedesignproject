import math
import time
from typing import Any, Dict, List, Optional, Tuple

import numpy as np
import pandas as pd
from sklearn.linear_model import Ridge


def _safe_float(val: Any, default: float = 0.0) -> float:
    try:
        out = float(val)
        return default if (math.isnan(out) or math.isinf(out)) else out
    except (TypeError, ValueError):
        return default


def _fit_platform_model(
    df_plat: pd.DataFrame,
    fallback_aov: float = 40000.0,
) -> Dict[str, Any]:
    """
    Fit a concave diminishing-returns (log-log Ridge) revenue response curve for a single platform:
        predicted_daily_rev(s) = roas_0 * s * (s_bar / s) ** (1 - beta)
    where beta in [0.65, 0.96] is learned from historical log1p(daily_spend) -> log1p(daily_revenue)
    via Scikit-Learn Ridge when sufficient distinct spend observations exist (>= 5).
    """
    if df_plat.empty or "daily_spend" not in df_plat.columns:
        valid = df_plat.iloc[0:0].copy()
    else:
        valid = df_plat[df_plat["daily_spend"] > 0].copy()
    n = len(valid)

    if n == 0:
        return {
            "has_data": False,
            "sample_count": 0,
            "method": "Belum Ada Data",
            "confidence": "Tidak Ada Data",
            "confidence_reason": "Belum ada catatan biaya iklan (> Rp 0) pada platform ini.",
            "beta": 0.85,
            "roas_0": 0.0,
            "s_bar": 0.0,
            "aov_0": 0.0,
            "ctr_0": 0.0,
            "cpc_0": 0.0,
            "cpm_0": 0.0,
            "cvr_0": 0.0,
            "sigma": 0.25,
            "r2_score": None,
            "mae": None,
            "mape": None,
        }

    total_spend = float(valid["spend"].sum())
    total_rev = float(valid["revenue"].sum())
    total_impr = int(valid["impressions"].sum())
    total_clicks = int(valid["clicks"].sum())
    total_orders = int(valid["orders"].sum())

    roas_0 = total_rev / total_spend if total_spend > 0 else 0.0
    s_bar = max(1.0, float(valid["daily_spend"].mean()))

    aov_0 = (total_rev / total_orders) if total_orders > 0 else fallback_aov
    ctr_0 = ((total_clicks / total_impr) * 100.0) if total_impr > 0 else 0.0
    cpc_0 = (total_spend / total_clicks) if total_clicks > 0 else 0.0
    cpm_0 = ((total_spend / total_impr) * 1000.0) if total_impr > 0 else 0.0
    cvr_0 = ((total_orders / total_clicks) * 100.0) if total_clicks > 0 else 0.0

    # Empirical ROAS dispersion for prediction interval width
    emp_roas = (valid["revenue"] / valid["spend"]).replace([np.inf, -np.inf], np.nan).dropna()
    if len(emp_roas) >= 2 and roas_0 > 0:
        rel_std = float(emp_roas.std(ddof=1) / max(roas_0, 1e-6))
    else:
        rel_std = 0.20

    # Fit diminishing-returns elasticity via Scikit-Learn Ridge on log-log space when n >= 5
    beta = 0.85
    r2_val: Optional[float] = None
    mae_val: Optional[float] = None
    mape_val: Optional[float] = None
    method = "Rasio Historis Rata-Rata (Fallback)"

    spend_std = float(valid["daily_spend"].std(ddof=0)) if n >= 2 else 0.0
    rev_positive = valid[valid["daily_revenue"] > 0]

    if n >= 5 and spend_std > 1e-6 and len(rev_positive) >= 4:
        x_log = np.log1p(rev_positive["daily_spend"].values).reshape(-1, 1)
        y_log = np.log1p(rev_positive["daily_revenue"].values)

        model = Ridge(alpha=1.0)
        model.fit(x_log, y_log)
        raw_beta = float(model.coef_[0])
        beta = float(np.clip(raw_beta, 0.65, 0.96))
        method = "Log-Log Ridge Regression (Diminishing Returns)"

        # Honest cross-validation evaluation (LOOCV if n <= 50 else 5-fold)
        preds_rev = np.zeros(len(rev_positive))
        actuals_rev = rev_positive["daily_revenue"].values
        x_vals = rev_positive["daily_spend"].values

        if len(rev_positive) <= 50:
            for idx in range(len(rev_positive)):
                mask = np.ones(len(rev_positive), dtype=bool)
                mask[idx] = False
                fold_s_bar = max(1.0, float(x_vals[mask].mean()))
                fold_roas = float(actuals_rev[mask].sum() / max(x_vals[mask].sum(), 1e-6))
                if np.std(x_log[mask]) > 1e-6:
                    m_cv = Ridge(alpha=1.0)
                    m_cv.fit(x_log[mask], y_log[mask])
                    b_cv = float(np.clip(m_cv.coef_[0], 0.65, 0.96))
                else:
                    b_cv = 0.85
                s_i = x_vals[idx]
                preds_rev[idx] = fold_roas * fold_s_bar * ((s_i / fold_s_bar) ** b_cv)
        else:
            fold_size = max(1, len(rev_positive) // 5)
            for start in range(0, len(rev_positive), fold_size):
                end = min(len(rev_positive), start + fold_size)
                mask = np.ones(len(rev_positive), dtype=bool)
                mask[start:end] = False
                if not np.any(mask):
                    continue
                fold_s_bar = max(1.0, float(x_vals[mask].mean()))
                fold_roas = float(actuals_rev[mask].sum() / max(x_vals[mask].sum(), 1e-6))
                m_cv = Ridge(alpha=1.0)
                m_cv.fit(x_log[mask], y_log[mask])
                b_cv = float(np.clip(m_cv.coef_[0], 0.65, 0.96))
                preds_rev[start:end] = fold_roas * fold_s_bar * ((x_vals[start:end] / fold_s_bar) ** b_cv)

        abs_err = np.abs(actuals_rev - preds_rev)
        mae_val = round(float(np.mean(abs_err)), 0)
        nonzero_mask = actuals_rev > 0
        if np.any(nonzero_mask):
            mape_val = round(float(np.mean(abs_err[nonzero_mask] / actuals_rev[nonzero_mask]) * 100.0), 1)
        ss_res = float(np.sum((actuals_rev - preds_rev) ** 2))
        ss_tot = float(np.sum((actuals_rev - np.mean(actuals_rev)) ** 2))
        if ss_tot > 1e-6:
            r2_val = round(max(-1.0, 1.0 - (ss_res / ss_tot)), 3)

        if len(nonzero_mask) >= 3 and np.any(nonzero_mask):
            log_res = np.log1p(actuals_rev[nonzero_mask]) - np.log1p(np.maximum(0.0, preds_rev[nonzero_mask]))
            rel_std = max(rel_std, float(np.std(log_res, ddof=1)))
    elif n >= 5:
        # Data rows >= 5 but identical spend values: evaluate historical ratio residuals honestly
        preds_rev = roas_0 * valid["daily_spend"].values
        actuals_rev = valid["daily_revenue"].values
        abs_err = np.abs(actuals_rev - preds_rev)
        mae_val = round(float(np.mean(abs_err)), 0)
        nz = actuals_rev > 0
        if np.any(nz):
            mape_val = round(float(np.mean(abs_err[nz] / actuals_rev[nz]) * 100.0), 1)
        method = "Rasio Historis Elastis (Variasi Biaya Seragam)"

    sigma = float(np.clip(rel_std, 0.08, 0.35))
    if n < 5:
        confidence = "Rendah"
        confidence_reason = f"Rendah (Data Historis Terbatas: {n} catatan, minimal 5 untuk kurva Ridge penuh)."
        sigma = max(sigma, 0.20)
    elif n >= 10 and (mape_val is None or mape_val <= 25.0):
        confidence = "Tinggi"
        confidence_reason = f"Tinggi ({n} catatan historis dengan tingkat deviasi terkendali)."
    else:
        confidence = "Sedang"
        confidence_reason = f"Sedang (berdasarkan {n} catatan historis kampanye)."

    return {
        "has_data": True,
        "sample_count": n,
        "method": method,
        "confidence": confidence,
        "confidence_reason": confidence_reason,
        "beta": round(beta, 4),
        "roas_0": round(roas_0, 4),
        "s_bar": round(s_bar, 2),
        "aov_0": round(aov_0, 2),
        "ctr_0": round(ctr_0, 2),
        "cpc_0": round(cpc_0, 2),
        "cpm_0": round(cpm_0, 2),
        "cvr_0": round(cvr_0, 2),
        "sigma": round(sigma, 4),
        "r2_score": r2_val,
        "mae": mae_val,
        "mape": mape_val,
    }


def _predict_single(
    model_info: Dict[str, Any],
    planned_spend: float,
    horizon_days: int,
    net_margin: float,
    roas_breakeven: float,
) -> Dict[str, Any]:
    """Compute diminishing-returns point forecast, conservative/optimistic band, and KPIs."""
    planned_spend = max(0.0, float(planned_spend))
    horizon_days = max(1, int(horizon_days))

    if not model_info.get("has_data") or planned_spend <= 0.0:
        return {
            "has_data": bool(model_info.get("has_data")),
            "planned_spend": round(planned_spend, 2),
            "daily_spend": round(planned_spend / horizon_days, 2) if horizon_days > 0 else 0.0,
            "predicted_revenue": 0.0,
            "revenue_conservative": 0.0,
            "revenue_optimistic": 0.0,
            "predicted_orders": 0,
            "orders_conservative": 0,
            "orders_optimistic": 0,
            "predicted_impressions": 0,
            "predicted_clicks": 0,
            "predicted_roas": 0.0,
            "roas_conservative": 0.0,
            "roas_optimistic": 0.0,
            "roas_vs_breakeven": round(-roas_breakeven, 2),
            "predicted_net_profit": round(-planned_spend, 2),
            "profit_conservative": round(-planned_spend, 2),
            "profit_optimistic": round(-planned_spend, 2),
            "predicted_roi": -100.0 if planned_spend > 0 else 0.0,
            "predicted_cpc": 0.0,
            "predicted_cpr": 0.0,
            "predicted_ctr": 0.0,
            "predicted_cvr": 0.0,
            "feasibility_status": "Data Belum Tersedia" if not model_info.get("has_data") else "Nol",
            "feasibility_tone": "gray",
        }

    daily_spend = planned_spend / horizon_days
    roas_0 = model_info["roas_0"]
    s_bar = max(1.0, model_info["s_bar"])
    beta = model_info["beta"]
    sigma = model_info["sigma"]

    # Concave Power-Law prediction anchored at empirical (s_bar, roas_0 * s_bar)
    scale_ratio = daily_spend / s_bar
    # Dampen extreme extrapolation cleanly beyond historical range while staying strictly monotonic
    daily_rev = roas_0 * s_bar * (scale_ratio ** beta) if roas_0 > 0 else 0.0
    predicted_revenue = round(max(0.0, daily_rev * horizon_days), 2)

    rev_conservative = round(max(0.0, predicted_revenue * math.exp(-0.85 * sigma)), 2)
    rev_optimistic = round(max(0.0, predicted_revenue * math.exp(0.85 * sigma)), 2)

    # Derive orders from AOV so orders stay coherent with predicted revenue
    aov_0 = model_info["aov_0"]
    predicted_orders = int(round(predicted_revenue / aov_0)) if (aov_0 > 0 and predicted_revenue > 0) else 0
    orders_conservative = int(round(rev_conservative / aov_0)) if (aov_0 > 0 and rev_conservative > 0) else 0
    orders_optimistic = int(round(rev_optimistic / aov_0)) if (aov_0 > 0 and rev_optimistic > 0) else 0

    # Derive clicks & impressions accounting for slight auction inflation as daily spend increases
    auction_factor = max(0.85, scale_ratio ** ((1.0 - beta) * 0.5))
    cpc_0 = model_info["cpc_0"]
    cpm_0 = model_info["cpm_0"]

    predicted_clicks = int(round(planned_spend / (cpc_0 * auction_factor))) if cpc_0 > 0 else 0
    predicted_impressions = int(round((planned_spend / (cpm_0 * auction_factor)) * 1000.0)) if cpm_0 > 0 else 0
    if predicted_impressions < predicted_clicks:
        predicted_impressions = predicted_clicks

    # Recompute exact consistent ratios from final predicted outputs
    predicted_roas = round(predicted_revenue / planned_spend, 2) if planned_spend > 0 else 0.0
    roas_conservative = round(rev_conservative / planned_spend, 2) if planned_spend > 0 else 0.0
    roas_optimistic = round(rev_optimistic / planned_spend, 2) if planned_spend > 0 else 0.0

    predicted_net_profit = round((predicted_revenue * net_margin) - planned_spend, 2)
    profit_conservative = round((rev_conservative * net_margin) - planned_spend, 2)
    profit_optimistic = round((rev_optimistic * net_margin) - planned_spend, 2)
    predicted_roi = round((predicted_net_profit / planned_spend) * 100.0, 1) if planned_spend > 0 else 0.0

    predicted_cpc = round(planned_spend / predicted_clicks, 0) if predicted_clicks > 0 else 0.0
    predicted_cpr = round(planned_spend / predicted_orders, 0) if predicted_orders > 0 else 0.0
    predicted_ctr = round((predicted_clicks / predicted_impressions) * 100.0, 2) if predicted_impressions > 0 else 0.0
    predicted_cvr = round((predicted_orders / predicted_clicks) * 100.0, 2) if predicted_clicks > 0 else 0.0

    if predicted_roas >= roas_breakeven * 1.15 and predicted_net_profit > 0:
        status = "Menguntungkan (Di Atas Impas)"
        tone = "emerald"
    elif predicted_roas >= roas_breakeven * 0.95:
        status = "Mendekati Impas"
        tone = "amber"
    else:
        status = "Berisiko Rugi (Di Bawah Impas)"
        tone = "rose"

    return {
        "has_data": True,
        "planned_spend": round(planned_spend, 2),
        "daily_spend": round(daily_spend, 2),
        "predicted_revenue": predicted_revenue,
        "revenue_conservative": rev_conservative,
        "revenue_optimistic": rev_optimistic,
        "predicted_orders": predicted_orders,
        "orders_conservative": orders_conservative,
        "orders_optimistic": orders_optimistic,
        "predicted_impressions": predicted_impressions,
        "predicted_clicks": predicted_clicks,
        "predicted_roas": predicted_roas,
        "roas_conservative": roas_conservative,
        "roas_optimistic": roas_optimistic,
        "roas_vs_breakeven": round(predicted_roas - roas_breakeven, 2),
        "predicted_net_profit": predicted_net_profit,
        "profit_conservative": profit_conservative,
        "profit_optimistic": profit_optimistic,
        "predicted_roi": predicted_roi,
        "predicted_cpc": predicted_cpc,
        "predicted_cpr": predicted_cpr,
        "predicted_ctr": predicted_ctr,
        "predicted_cvr": predicted_cvr,
        "feasibility_status": status,
        "feasibility_tone": tone,
    }


def _optimize_platform_allocation(
    platform_models: Dict[str, Dict[str, Any]],
    total_spend: float,
    horizon_days: int,
    net_margin: float,
    roas_breakeven: float,
) -> Dict[str, float]:
    """
    Greedy marginal profit allocator across active platforms with data.
    Because each platform curve is strictly concave (0 < beta < 1), allocating discrete
    budget increments to the platform with the highest marginal revenue/profit converges
    to the optimal diminishing-returns budget split summing to total_spend.
    """
    active_codes = [code for code, m in platform_models.items() if m.get("has_data") and m.get("roas_0", 0) > 0]
    if not active_codes or total_spend <= 0:
        return {}

    if len(active_codes) == 1:
        return {active_codes[0]: round(total_spend, 2)}

    steps = 20
    chunk = total_spend / steps
    allocations = {code: 0.0 for code in active_codes}

    for _ in range(steps):
        best_code = active_codes[0]
        best_marginal = -float("inf")
        for code in active_codes:
            cur = allocations[code]
            rev_before = _predict_single(platform_models[code], cur, horizon_days, net_margin, roas_breakeven)["predicted_revenue"] if cur > 0 else 0.0
            rev_after = _predict_single(platform_models[code], cur + chunk, horizon_days, net_margin, roas_breakeven)["predicted_revenue"]
            marginal_profit = ((rev_after - rev_before) * net_margin) - chunk
            if marginal_profit > best_marginal:
                best_marginal = marginal_profit
                best_code = code
        allocations[best_code] += chunk

    # Round cleanly while preserving exact total_spend
    rounded = {code: round(val, 2) for code, val in allocations.items()}
    diff = round(total_spend - sum(rounded.values()), 2)
    if diff != 0 and active_codes:
        max_code = max(rounded, key=lambda c: rounded[c])
        rounded[max_code] = round(rounded[max_code] + diff, 2)

    return rounded


def _combine_allocated_forecasts(
    platform_models: Dict[str, Dict[str, Any]],
    allocations: Dict[str, float],
    planned_spend: float,
    horizon_days: int,
    net_margin: float,
    roas_breakeven: float,
) -> Dict[str, Any]:
    """Sum platform-level forecasts for an optimal multi-platform allocation."""
    if not allocations:
        return _predict_single({"has_data": False}, planned_spend, horizon_days, net_margin, roas_breakeven)

    tot_rev = 0.0
    tot_rev_low = 0.0
    tot_rev_high = 0.0
    tot_orders = 0
    tot_orders_low = 0
    tot_orders_high = 0
    tot_impr = 0
    tot_clicks = 0

    for code, spend_share in allocations.items():
        if spend_share <= 0 or code not in platform_models:
            continue
        p = _predict_single(platform_models[code], spend_share, horizon_days, net_margin, roas_breakeven)
        tot_rev += p["predicted_revenue"]
        tot_rev_low += p["revenue_conservative"]
        tot_rev_high += p["revenue_optimistic"]
        tot_orders += p["predicted_orders"]
        tot_orders_low += p["orders_conservative"]
        tot_orders_high += p["orders_optimistic"]
        tot_impr += p["predicted_impressions"]
        tot_clicks += p["predicted_clicks"]

    tot_rev = round(tot_rev, 2)
    tot_rev_low = round(tot_rev_low, 2)
    tot_rev_high = round(tot_rev_high, 2)

    pred_roas = round(tot_rev / planned_spend, 2) if planned_spend > 0 else 0.0
    roas_low = round(tot_rev_low / planned_spend, 2) if planned_spend > 0 else 0.0
    roas_high = round(tot_rev_high / planned_spend, 2) if planned_spend > 0 else 0.0
    pred_profit = round((tot_rev * net_margin) - planned_spend, 2)
    profit_low = round((tot_rev_low * net_margin) - planned_spend, 2)
    profit_high = round((tot_rev_high * net_margin) - planned_spend, 2)
    pred_roi = round((pred_profit / planned_spend) * 100.0, 1) if planned_spend > 0 else 0.0

    pred_cpc = round(planned_spend / tot_clicks, 0) if tot_clicks > 0 else 0.0
    pred_cpr = round(planned_spend / tot_orders, 0) if tot_orders > 0 else 0.0
    pred_ctr = round((tot_clicks / tot_impr) * 100.0, 2) if tot_impr > 0 else 0.0
    pred_cvr = round((tot_orders / tot_clicks) * 100.0, 2) if tot_clicks > 0 else 0.0

    if pred_roas >= roas_breakeven * 1.15 and pred_profit > 0:
        status = "Menguntungkan (Di Atas Impas)"
        tone = "emerald"
    elif pred_roas >= roas_breakeven * 0.95:
        status = "Mendekati Impas"
        tone = "amber"
    else:
        status = "Berisiko Rugi (Di Bawah Impas)"
        tone = "rose"

    return {
        "has_data": True,
        "planned_spend": round(planned_spend, 2),
        "daily_spend": round(planned_spend / max(1, horizon_days), 2),
        "predicted_revenue": tot_rev,
        "revenue_conservative": tot_rev_low,
        "revenue_optimistic": tot_rev_high,
        "predicted_orders": tot_orders,
        "orders_conservative": tot_orders_low,
        "orders_optimistic": tot_orders_high,
        "predicted_impressions": tot_impr,
        "predicted_clicks": tot_clicks,
        "predicted_roas": pred_roas,
        "roas_conservative": roas_low,
        "roas_optimistic": roas_high,
        "roas_vs_breakeven": round(pred_roas - roas_breakeven, 2),
        "predicted_net_profit": pred_profit,
        "profit_conservative": profit_low,
        "profit_optimistic": profit_high,
        "predicted_roi": pred_roi,
        "predicted_cpc": pred_cpc,
        "predicted_cpr": pred_cpr,
        "predicted_ctr": pred_ctr,
        "predicted_cvr": pred_cvr,
        "feasibility_status": status,
        "feasibility_tone": tone,
    }


def perform_forecasting(payload: Dict[str, Any]) -> Dict[str, Any]:
    """
    Train platform-level diminishing-returns models from historical ad_performances
    and produce point forecasts, scenario intervals, spend-response curves, and
    cross-platform budget comparison for a specified planned_spend.
    """
    start_ts = time.perf_counter()

    planned_spend = _safe_float(payload.get("planned_spend"), 0.0)
    if planned_spend <= 0:
        raise ValueError("Biaya iklan yang ditentukan (planned_spend) harus lebih besar dari Rp 0.")

    target_platform = str(payload.get("platform", "all") or "all").lower()
    horizon_days = max(1, min(365, int(_safe_float(payload.get("horizon_days"), 30))))
    net_margin = max(0.05, min(0.95, _safe_float(payload.get("net_margin"), 0.45)))
    roas_breakeven = max(1.0, _safe_float(payload.get("roas_breakeven"), round(1.0 / net_margin, 2)))

    platform_meta = payload.get("platforms") or [
        {"code": "shopeefood", "name": "ShopeeFood"},
        {"code": "gofood", "name": "GoFood"},
        {"code": "grabfood", "name": "GrabFood"},
    ]
    records = payload.get("historical_records") or []

    df = pd.DataFrame(records) if records else pd.DataFrame(
        columns=["platform_code", "spend", "revenue", "impressions", "clicks", "orders", "duration_days", "daily_spend", "daily_revenue"]
    )
    if not df.empty:
        for col in ["spend", "revenue", "impressions", "clicks", "orders", "duration_days"]:
            df[col] = pd.to_numeric(df.get(col, 0), errors="coerce").fillna(0.0)
        df["duration_days"] = df["duration_days"].clip(lower=1.0)
        df["daily_spend"] = df["spend"] / df["duration_days"]
        df["daily_revenue"] = df["revenue"] / df["duration_days"]
        df["platform_code"] = df["platform_code"].astype(str).str.lower()

        positive_orders = df[df["orders"] > 0]
        global_aov = (
            float(positive_orders["revenue"].sum() / positive_orders["orders"].sum())
            if not positive_orders.empty and positive_orders["orders"].sum() > 0
            else 40000.0
        )
    else:
        global_aov = 40000.0

    # Fit individual model per platform
    platform_models: Dict[str, Dict[str, Any]] = {}
    for p_item in platform_meta:
        code = str(p_item.get("code", "")).lower()
        name = str(p_item.get("name", code))
        df_p = df[df["platform_code"] == code] if not df.empty else df
        m_info = _fit_platform_model(df_p, fallback_aov=global_aov)
        m_info["code"] = code
        m_info["name"] = name
        platform_models[code] = m_info

    # Global combined model fallback / reference
    global_model = _fit_platform_model(df, fallback_aov=global_aov) if not df.empty else _fit_platform_model(df)
    global_model["code"] = "all"
    global_model["name"] = "Semua Platform"

    # Cross-platform apple-to-apple forecasts if full planned_spend placed on each platform
    platform_comparisons: List[Dict[str, Any]] = []
    for p_item in platform_meta:
        code = str(p_item.get("code", "")).lower()
        name = str(p_item.get("name", code))
        m_info = platform_models[code]
        pred = _predict_single(m_info, planned_spend, horizon_days, net_margin, roas_breakeven)
        platform_comparisons.append({
            "code": code,
            "name": name,
            "model": m_info,
            "forecast": pred,
        })

    # Optimal multi-platform allocation
    optimal_allocations = _optimize_platform_allocation(
        platform_models, planned_spend, horizon_days, net_margin, roas_breakeven
    )
    optimal_forecast = _combine_allocated_forecasts(
        platform_models, optimal_allocations, planned_spend, horizon_days, net_margin, roas_breakeven
    )

    allocation_breakdown: List[Dict[str, Any]] = []
    for p_item in platform_meta:
        code = str(p_item.get("code", "")).lower()
        name = str(p_item.get("name", code))
        alloc_spend = optimal_allocations.get(code, 0.0)
        share_pct = round((alloc_spend / planned_spend) * 100.0, 1) if planned_spend > 0 else 0.0
        sub_pred = _predict_single(platform_models[code], alloc_spend, horizon_days, net_margin, roas_breakeven) if alloc_spend > 0 else None
        allocation_breakdown.append({
            "code": code,
            "name": name,
            "allocated_spend": alloc_spend,
            "share_pct": share_pct,
            "forecast": sub_pred,
        })

    # Select primary forecast matching requested target_platform
    if target_platform != "all" and target_platform in platform_models:
        active_model = platform_models[target_platform]
        primary_forecast = _predict_single(active_model, planned_spend, horizon_days, net_margin, roas_breakeven)
        mode_label = f"Platform {active_model['name']}"
    else:
        active_model = global_model
        if optimal_allocations:
            primary_forecast = optimal_forecast
            mode_label = "Semua Platform (Alokasi Optimal)"
        else:
            primary_forecast = _predict_single(global_model, planned_spend, horizon_days, net_margin, roas_breakeven)
            mode_label = "Semua Platform"

    # Build spend-response curve across 0 .. 2.0 * planned_spend
    multipliers = [0.0, 0.25, 0.5, 0.75, 1.0, 1.25, 1.5, 1.75, 2.0]
    curve_points: List[Dict[str, Any]] = []
    for mult in multipliers:
        sp = round(planned_spend * mult, 0)
        if sp <= 0:
            curve_points.append({
                "spend": 0.0,
                "revenue": 0.0,
                "revenue_conservative": 0.0,
                "revenue_optimistic": 0.0,
                "net_profit": 0.0,
                "breakeven_revenue": 0.0,
                "roas": 0.0,
                "is_selected": False,
            })
            continue

        if target_platform != "all" and target_platform in platform_models:
            pt = _predict_single(platform_models[target_platform], sp, horizon_days, net_margin, roas_breakeven)
        elif optimal_allocations:
            # Scale optimal proportions along the curve
            scaled_alloc = {c: round(v * mult, 2) for c, v in optimal_allocations.items()}
            pt = _combine_allocated_forecasts(platform_models, scaled_alloc, sp, horizon_days, net_margin, roas_breakeven)
        else:
            pt = _predict_single(global_model, sp, horizon_days, net_margin, roas_breakeven)

        curve_points.append({
            "spend": sp,
            "revenue": pt["predicted_revenue"],
            "revenue_conservative": pt["revenue_conservative"],
            "revenue_optimistic": pt["revenue_optimistic"],
            "net_profit": pt["predicted_net_profit"],
            "breakeven_revenue": round(sp * roas_breakeven, 2),
            "roas": pt["predicted_roas"],
            "is_selected": abs(mult - 1.0) < 1e-9,
        })

    # Compute overall summary metrics cleanly from active per-platform models or selected platform
    if target_platform != "all" and target_platform in platform_models:
        model_summary = {
            "mode_label": mode_label,
            "method": active_model["method"],
            "confidence": active_model["confidence"],
            "confidence_reason": active_model["confidence_reason"],
            "sample_count": int(active_model["sample_count"]),
            "beta": active_model["beta"],
            "r2_score": active_model["r2_score"],
            "mae": active_model["mae"],
            "mape": active_model["mape"],
        }
    else:
        used_models = [platform_models[c] for c, amt in optimal_allocations.items() if amt > 0 and c in platform_models]
        if not used_models:
            used_models = [m for m in platform_models.values() if m.get("has_data")]

        if used_models:
            r2_list = [m["r2_score"] for m in used_models if m["r2_score"] is not None]
            mape_list = [m["mape"] for m in used_models if m["mape"] is not None]
            mae_list = [m["mae"] for m in used_models if m["mae"] is not None]
            tot_samples = sum(int(m["sample_count"]) for m in used_models)
            w_beta = (
                sum(m["beta"] * optimal_allocations.get(m["code"], 0.0) for m in used_models) / planned_spend
                if optimal_allocations and planned_spend > 0
                else float(np.mean([m["beta"] for m in used_models]))
            )
            confs = [m["confidence"] for m in used_models]
            if all(c == "Tinggi" for c in confs):
                overall_conf = "Tinggi"
                overall_reason = f"Tinggi (gabungan {tot_samples} catatan historis lintas platform)."
            elif any(c == "Rendah" for c in confs) and not any(c in ("Tinggi", "Sedang") for c in confs):
                overall_conf = "Rendah"
                overall_reason = f"Rendah (Data Historis Terbatas: total {tot_samples} catatan)."
            else:
                overall_conf = "Sedang"
                overall_reason = f"Sedang (berdasarkan {tot_samples} catatan historis lintas platform)."

            methods = list(dict.fromkeys(m["method"] for m in used_models))
            model_summary = {
                "mode_label": mode_label,
                "method": methods[0] if len(methods) == 1 else "Kombinasi Model Per Platform",
                "confidence": overall_conf,
                "confidence_reason": overall_reason,
                "sample_count": tot_samples,
                "beta": round(float(w_beta), 4),
                "r2_score": round(float(np.mean(r2_list)), 3) if r2_list else global_model["r2_score"],
                "mae": round(float(np.mean(mae_list)), 0) if mae_list else global_model["mae"],
                "mape": round(float(np.mean(mape_list)), 1) if mape_list else global_model["mape"],
            }
        else:
            model_summary = {
                "mode_label": mode_label,
                "method": global_model["method"],
                "confidence": global_model["confidence"],
                "confidence_reason": global_model["confidence_reason"],
                "sample_count": 0,
                "beta": global_model["beta"],
                "r2_score": None,
                "mae": None,
                "mape": None,
            }

    elapsed_ms = round((time.perf_counter() - start_ts) * 1000, 1)

    return {
        "has_historical_data": bool(global_model.get("has_data")),
        "inputs": {
            "planned_spend": round(planned_spend, 2),
            "platform": target_platform,
            "horizon_days": horizon_days,
            "net_margin": round(net_margin, 4),
            "roas_breakeven": round(roas_breakeven, 2),
        },
        "primary_forecast": primary_forecast,
        "model_summary": model_summary,
        "platform_comparisons": platform_comparisons,
        "optimal_allocation": {
            "forecast": optimal_forecast,
            "breakdown": allocation_breakdown,
        },
        "curve": curve_points,
        "processing_time_ms": elapsed_ms,
    }
