
import numpy as np
from sklearn.cluster import KMeans
import os
import json

file_path = os.path.join(os.path.dirname(__file__), 'users_features.json')


with open(file_path, 'r', encoding='utf-8') as f:
    users_data = json.load(f)
print(" user data :\n", users_data)
X = []
user_ids = []

for user in users_data:
    row = (
        [user['latitude'], user['longitude'], user['average_price']]
        + user['chalet_features']
        + user['cuisine_type']
        + user['trips']
    )
    X.append(row)
    user_ids.append(user['id'])


print(" X:\n", X)

X = np.array(X, dtype=float)
print("Shape of X:", X.shape)
print("First 2 rows:\n", X[:2])


kmeans = KMeans(n_clusters=10, random_state=0)
kmeans.fit(X)
labels = kmeans.labels_

print("Cluster Centers :\n", kmeans.cluster_centers_)


cluster_results = [{'user_id': uid, 'cluster': int(label)} for uid, label in zip(user_ids, labels)]

output_path = os.path.join(os.path.dirname(__file__), 'users_clusters_result.json')
with open(output_path, 'w', encoding='utf-8') as f:
    json.dump(cluster_results, f, ensure_ascii=False, indent=4)

print(f"Clustering done! Results saved in {output_path}")
cluster_centers = [{'cluster': idx, 'center': center.tolist()} for idx, center in enumerate(kmeans.cluster_centers_)]
centers_path = os.path.join(os.path.dirname(__file__), 'clusters_centers.json')
with open(centers_path, 'w', encoding='utf-8') as f:
    json.dump(cluster_centers, f, ensure_ascii=False, indent=4)


print(f"Cluster centers saved in {centers_path}")
