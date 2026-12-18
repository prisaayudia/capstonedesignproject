import json
import os
import sys

# Ensure current directory is in sys.path
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

from forecast_engine import perform_forecasting


def main():
    try:
        if len(sys.argv) >= 2 and sys.argv[1].strip():
            raw_input = sys.argv[1]
        else:
            raw_input = sys.stdin.read()

        if not raw_input or not raw_input.strip():
            print(json.dumps({"error": "No input JSON provided"}))
            sys.exit(1)

        payload = json.loads(raw_input)
        result = perform_forecasting(payload)
        print(json.dumps(result))
    except Exception as e:
        print(json.dumps({"error": str(e)}))
        sys.exit(1)


if __name__ == "__main__":
    main()
