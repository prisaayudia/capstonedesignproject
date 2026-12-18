import time
import numpy as np
import pandas as pd
from sklearn.cluster import KMeans
from sklearn.preprocessing import StandardScaler
from sklearn.metrics import silhouette_score
from typing import List, Dict, Any

FEATURE_COLUMNS = [
    'spend', 'revenue', 'impressions', 'clicks', 'orders',
    'ctr', 'cpc', 'cpr', 'roas'
]


def assign_centroid_cluster_labels(df: pd.DataFrame, sorted_cluster_ids: List[int]) -> Dict[int, Dict[str, Any]]:
    """
    Assign human-readable business labels ('Bintang', 'Potensial', 'Boros', 'Tidak Aktif')
    strictly based on each cluster centroid's performance characteristics (ROAS, CTR, Spend),
    not by raw cluster ID.
    """
    cluster_stats = df.groupby('raw_cluster')[['roas', 'ctr', 'cpr', 'spend', 'revenue']].mean()
    median_spend = float(df['spend'].median()) if len(df) > 0 else 0.0
    median_ctr = float(df['ctr'].median()) if len(df) > 0 else 0.0

    k_count = len(sorted_cluster_ids)
    mapping: Dict[int, Dict[str, Any]] = {}

    for rank_idx, raw_id in enumerate(sorted_cluster_ids):
        row = cluster_stats.loc[raw_id]
        c_roas = float(row['roas'])
        c_ctr = float(row['ctr'])
        c_spend = float(row['spend'])

        if rank_idx == 0:
            if c_roas > 0 and c_ctr >= median_ctr:
                label_name = 'Bintang'
                action = 'Skala (+10–20%)'
                strategy = 'Pertahankan performa dan tingkatkan anggaran bertahap +10% hingga +20%.'
            else:
                label_name = 'Bintang'
                action = 'Skala (+10–20%)'
                strategy = 'Klaster dengan ROAS tertinggi; layak ditambah anggaran secara terukur.'
        elif rank_idx == k_count - 1 and k_count >= 3:
            if c_spend >= median_spend and c_spend > 0:
                label_name = 'Boros'
                action = 'Kurangi / Hentikan'
                strategy = 'Biaya iklan besar namun ROAS rendah; hentikan atau pangkas anggaran.'
            else:
                label_name = 'Tidak Aktif'
                action = 'Evaluasi / Aktifkan'
                strategy = 'Aktivitas dan belanja iklan rendah; evaluasi relevansi atau hentikan.'
        else:
            if c_spend < median_spend * 0.4 and c_roas <= 1.0:
                label_name = 'Tidak Aktif'
                action = 'Evaluasi Data'
                strategy = 'Volume belanja sangat rendah; kumpulkan data atau evaluasi penayangan.'
            elif c_roas < 1.5 and c_spend >= median_spend:
                label_name = 'Boros'
                action = 'Kurangi Anggaran'
                strategy = 'ROAS di bawah target dengan belanja signifikan; kurangi anggaran dan perbaiki.'
            else:
                label_name = 'Potensial'
                action = 'Optimasi Aset'
                strategy = 'Performa cukup baik; optimalkan visual/kata kunci/promo agar naik ke Bintang.'

        mapping[raw_id] = {
            'order_idx': rank_idx,
            'name': label_name,
            'action': action,
            'strategy': strategy,
        }

    return mapping


def perform_clustering(campaigns: List[Dict[str, Any]], k: int = 0) -> Dict[str, Any]:
    """
    Perform K-Means clustering on marketing campaign data using Scikit-learn.
    If k == 0 (auto), evaluates K in [2..min(5, n-1)] and selects K with highest Silhouette Score
    while returning Elbow inertia scores for comparison.
    """
    start_ts = time.perf_counter()

    if len(campaigns) < 2:
        raise ValueError(f"Minimal 2 kampanye diperlukan untuk klasterisasi (saat ini: {len(campaigns)}).")

    df = pd.DataFrame(campaigns)

    # 1. Preprocessing & Data Cleaning
    for col in FEATURE_COLUMNS:
        if col not in df.columns:
            df[col] = 0.0
        else:
            df[col] = pd.to_numeric(df[col], errors='coerce').fillna(0.0)

    # Mathematical consistency
    df['ctr'] = np.where(df['impressions'] > 0, (df['clicks'] / df['impressions']) * 100, 0.0)
    df['cpc'] = np.where(df['clicks'] > 0, df['spend'] / df['clicks'], 0.0)
    df['roas'] = np.where(df['spend'] > 0, df['revenue'] / df['spend'], 0.0)
    df['cpr'] = np.where(df['orders'] > 0, df['spend'] / df['orders'], 0.0)

    X = df[FEATURE_COLUMNS].values

    # 2. StandardScaler Normalization
    scaler = StandardScaler()
    X_scaled = scaler.fit_transform(X)

    # 3. Elbow & Silhouette evaluation for K in [2..min(5, len(df))]
    elbow_scores = []
    best_k = 2
    best_sil = -1.0
    max_k_check = min(5, len(df))

    for check_k in range(2, max_k_check + 1):
        km_test = KMeans(n_clusters=check_k, random_state=42, n_init=10, max_iter=300)
        lbl_test = km_test.fit_predict(X_scaled)
        sil_test = 0.0
        if len(df) > check_k and len(np.unique(lbl_test)) > 1:
            try:
                sil_test = float(silhouette_score(X_scaled, lbl_test))
            except Exception:
                sil_test = 0.0

        elbow_scores.append({
            'k': check_k,
            'inertia': round(float(km_test.inertia_), 2),
            'silhouette': round(sil_test, 4),
        })

        if sil_test > best_sil:
            best_sil = sil_test
            best_k = check_k

    # Choose K: auto (k == 0) selects best Silhouette Score, else clamp explicit K
    if k <= 0:
        k_val = best_k if len(df) > 2 else 2
    else:
        k_val = min(max(2, k), len(df))

    # 4. Final K-Means Clustering
    kmeans = KMeans(n_clusters=k_val, random_state=42, n_init=10, max_iter=300)
    labels = kmeans.fit_predict(X_scaled)
    df['raw_cluster'] = labels

    inertia = float(kmeans.inertia_)
    sil_score = 0.0
    if len(df) > k_val and len(np.unique(labels)) > 1:
        try:
            sil_score = float(silhouette_score(X_scaled, labels))
        except Exception:
            sil_score = 0.0

    # 5. Sort clusters by centroid ROAS desc, CPR asc, and label from centroid position
    cluster_means = df.groupby('raw_cluster')[['roas', 'cpr', 'spend', 'revenue', 'orders']].mean()
    sorted_cluster_ids = cluster_means.sort_values(by=['roas', 'cpr'], ascending=[False, True]).index.tolist()
    cluster_mapping = assign_centroid_cluster_labels(df, sorted_cluster_ids)

    df['cluster_label'] = df['raw_cluster'].map(lambda x: cluster_mapping[x]['order_idx'])
    df['cluster_name'] = df['raw_cluster'].map(lambda x: cluster_mapping[x]['name'])
    df['action_recommendation'] = df['raw_cluster'].map(lambda x: cluster_mapping[x]['action'])

    # 6. Distance to Centroids
    centroids_scaled = kmeans.cluster_centers_
    distances = []
    for idx, row_scaled in enumerate(X_scaled):
        raw_c = labels[idx]
        centroid = centroids_scaled[raw_c]
        dist = np.linalg.norm(row_scaled - centroid)
        distances.append(round(float(dist), 4))
    df['distance_to_centroid'] = distances

    # 7. Summary of each cluster
    clusters_summary = []
    total_spend_all = df['spend'].sum()

    for raw_id in sorted_cluster_ids:
        c_meta = cluster_mapping[raw_id]
        c_sub = df[df['raw_cluster'] == raw_id]
        c_spend = float(c_sub['spend'].sum())
        spend_pct = round((c_spend / total_spend_all * 100), 1) if total_spend_all > 0 else 0.0

        clusters_summary.append({
            'cluster_label': c_meta['order_idx'],
            'cluster_name': c_meta['name'],
            'action_recommendation': c_meta['action'],
            'strategy_text': c_meta['strategy'],
            'count': int(len(c_sub)),
            'percent_count': round(len(c_sub) / len(df) * 100, 1),
            'total_spend': round(c_spend, 2),
            'spend_percentage': spend_pct,
            'total_revenue': round(float(c_sub['revenue'].sum()), 2),
            'avg_roas': round(float(c_sub['roas'].mean()), 2),
            'avg_cpr': round(float(c_sub['cpr'].mean()), 0),
            'avg_ctr': round(float(c_sub['ctr'].mean()), 2),
            'avg_cpc': round(float(c_sub['cpc'].mean()), 0),
        })

    # 8. Format itemized campaigns response
    campaigns_output = []
    for _, row in df.iterrows():
        campaigns_output.append({
            'campaign_id': int(row.get('campaign_id', 0)),
            'campaign_code': str(row.get('campaign_code', '')),
            'name': str(row.get('name', '')),
            'platform': str(row.get('platform', '')),
            'cluster_label': int(row['cluster_label']),
            'cluster_name': str(row['cluster_name']),
            'action_recommendation': str(row['action_recommendation']),
            'distance_to_centroid': float(row['distance_to_centroid']),
            'features': {
                'spend': round(float(row['spend']), 2),
                'revenue': round(float(row['revenue']), 2),
                'impressions': int(row['impressions']),
                'clicks': int(row['clicks']),
                'orders': int(row['orders']),
                'ctr': round(float(row['ctr']), 2),
                'cpc': round(float(row['cpc']), 2),
                'cpr': round(float(row['cpr']), 2),
                'roas': round(float(row['roas']), 2),
            }
        })

    elapsed_ms = round((time.perf_counter() - start_ts) * 1000, 2)

    return {
        'status': 'success',
        'k': k_val,
        'k_auto_selected': k <= 0,
        'inertia': round(inertia, 4),
        'silhouette_score': round(sil_score, 4),
        'total_campaigns': len(df),
        'elbow_scores': elbow_scores,
        'clusters_summary': clusters_summary,
        'clusters': campaigns_output,
        'processing_time_ms': elapsed_ms,
    }
