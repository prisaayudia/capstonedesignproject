import sys
import json
import os

# Ensure current directory is in sys.path
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

from cluster_engine import perform_clustering

def main():
    if len(sys.argv) < 2:
        print(json.dumps({"error": "No input JSON provided"}))
        sys.exit(1)

    try:
        raw_input = sys.argv[1]
        payload = json.loads(raw_input)
        k = int(payload.get('k', 3))
        campaigns = payload.get('campaigns', [])

        result = perform_clustering(campaigns, k=k)
        print(json.dumps(result))
    except Exception as e:
        print(json.dumps({"error": str(e)}))
        sys.exit(1)

if __name__ == '__main__':
    main()

