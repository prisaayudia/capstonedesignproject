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

def perform_clustering(campaigns: List[Dict[str, Any]], k: int = 3) -> Dict[str, Any]:
    """
    Perform K-Means clustering on marketing campaign data using Scikit-learn.
    Includes data preprocessing, StandardScaler normalization, Elbow Method,
    Silhouette Score, and prescriptive domain-driven cluster interpretation.
    """
    if len(campaigns) < k:
        raise ValueError(f"Jumlah kampanye ({len(campaigns)}) tidak cukup untuk K={k}.")

    df = pd.DataFrame(campaigns)

    # 1. Preprocessing & Data Cleaning
    for col in FEATURE_COLUMNS:
        if col not in df.columns:
            df[col] = 0.0
        else:
            df[col] = pd.to_numeric(df[col], errors='coerce').fillna(0.0)

    # Re-calculate derived metrics to ensure mathematical consistency
    # CTR = (Clicks / Impressions) * 100
    df['ctr'] = np.where(df['impressions'] > 0, (df['clicks'] / df['impressions']) * 100, 0.0)
    # CPC = Spend / Clicks
    df['cpc'] = np.where(df['clicks'] > 0, df['spend'] / df['clicks'], 0.0)
    # ROAS = Revenue / Spend
    df['roas'] = np.where(df['spend'] > 0, df['revenue'] / df['spend'], 0.0)
    # CPR = Spend / Orders
    df['cpr'] = np.where(df['orders'] > 0, df['spend'] / df['orders'], 0.0)

    # Extract feature matrix
    X = df[FEATURE_COLUMNS].values

    # 2. Feature Normalization using StandardScaler
    scaler = StandardScaler()
    X_scaled = scaler.fit_transform(X)

    # 3. K-Means Clustering
    k_val = min(max(2, k), len(df))
    kmeans = KMeans(n_clusters=k_val, random_state=42, n_init=10, max_iter=300)
    labels = kmeans.fit_predict(X_scaled)
    df['raw_cluster'] = labels

    # 4. Evaluation Metrics
    # Inertia
    inertia = float(kmeans.inertia_)

    # Silhouette Score (requires at least 2 clusters and less than n_samples)
    sil_score = 0.0
    if len(df) > k_val and len(np.unique(labels)) > 1:
        try:
            sil_score = float(silhouette_score(X_scaled, labels))
        except Exception:
            sil_score = 0.0

    # 5. Elbow Method evaluation for K in [2, 3, 4, 5, 6]
    elbow_scores = []
    max_k_check = min(6, len(df))
    for check_k in range(2, max_k_check + 1):
        km_test = KMeans(n_clusters=check_k, random_state=42, n_init=5)
        km_test.fit(X_scaled)
        elbow_scores.append({
            'k': check_k,
            'inertia': round(float(km_test.inertia_), 2)
        })

    # 6. Prescriptive Cluster Ranking & Interpretation
    # Group by raw cluster and compute mean ROAS and mean CPR
    cluster_means = df.groupby('raw_cluster')[['roas', 'cpr', 'spend', 'revenue', 'orders']].mean()

    # Sort clusters: Highest ROAS first, lowest CPR as tie-breaker
    # Priority: High Performance -> Medium Performance -> Low Performance
    sorted_cluster_ids = cluster_means.sort_values(by=['roas', 'cpr'], ascending=[False, True]).index.tolist()

    # Map raw cluster ID to ordered human-readable names and action recommendations
    cluster_mapping = {}
    names_pool = [
        ("Klaster 1: High Performance", "Scale +25%", "Tingkatkan alokasi bujet harian +25% pada kampanye ini untuk memaksimalkan capture omzet."),
        ("Klaster 2: Medium Performance", "Aset Visual", "Perbarui visual menu dan jadwalkan uji A/B untuk meningkatkan konversi dan menurunkan CPR."),
        ("Klaster 3: Low Performance", "Hentikan Segera", "Hentikan atau evaluasi ulang materi iklan ini. Alihkan anggaran ke kampanye High Performance."),
        ("Klaster 4: Underperforming", "Pangkas Bujet", "Pangkas bujet harian dan perbaiki targeting radius outlet."),
        ("Klaster 5: Experimental", "Review Manual", "Tinjau performa menu baru dan optimalkan kata kunci.")
    ]

    for new_idx, raw_id in enumerate(sorted_cluster_ids):
        name_info = names_pool[new_idx] if new_idx < len(names_pool) else (f"Klaster {new_idx+1}", "Review", "Tinjau performa")
        cluster_mapping[raw_id] = {
            'order_idx': new_idx,
            'name': name_info[0],
            'action': name_info[1],
            'strategy': name_info[2]
        }

    df['cluster_label'] = df['raw_cluster'].map(lambda x: cluster_mapping[x]['order_idx'])
    df['cluster_name'] = df['raw_cluster'].map(lambda x: cluster_mapping[x]['name'])
    df['action_recommendation'] = df['raw_cluster'].map(lambda x: cluster_mapping[x]['action'])

    # 7. Distance to Centroids
    centroids_scaled = kmeans.cluster_centers_
    distances = []
    for idx, row_scaled in enumerate(X_scaled):
        raw_c = labels[idx]
        centroid = centroids_scaled[raw_c]
        dist = np.linalg.norm(row_scaled - centroid)
        distances.append(round(float(dist), 4))
    df['distance_to_centroid'] = distances

    # 8. Summary of each cluster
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

    # 9. Format itemized campaigns response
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

    return {
        'status': 'success',
        'k': k_val,
        'inertia': round(inertia, 4),
        'silhouette_score': round(sil_score, 4),
        'total_campaigns': len(df),
        'elbow_scores': elbow_scores,
        'clusters_summary': clusters_summary,
        'clusters': campaigns_output,
    }

