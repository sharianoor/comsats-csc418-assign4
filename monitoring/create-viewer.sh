#!/usr/bin/env bash
set -euo pipefail
: "${GRAFANA_ADMIN_USER:?set admin username}"
: "${GRAFANA_ADMIN_PASSWORD:?set admin password}"
: "${GRAFANA_VIEWER_USER:?set viewer username}"
: "${GRAFANA_VIEWER_PASSWORD:?set viewer password}"
api='http://127.0.0.1:3000/api/admin/users'
payload=$(printf '{"name":"Assignment evaluator","email":"%s@invalid.local","login":"%s","password":"%s","OrgId":1,"role":"Viewer"}' "$GRAFANA_VIEWER_USER" "$GRAFANA_VIEWER_USER" "$GRAFANA_VIEWER_PASSWORD")
curl --fail --silent --show-error --user "$GRAFANA_ADMIN_USER:$GRAFANA_ADMIN_PASSWORD" -H 'Content-Type: application/json' -d "$payload" "$api" >/dev/null
echo "Created Grafana Viewer account: $GRAFANA_VIEWER_USER"
