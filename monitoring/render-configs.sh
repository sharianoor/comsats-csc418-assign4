#!/usr/bin/env bash
set -euo pipefail
: "${MASTER_PRIVATE_IP:?set the master's private IP}"
: "${WORKER_PRIVATE_IP:?set the worker's private IP}"
: "${GMAIL_ADDRESS:?set the Gmail sender address}"
: "${GMAIL_APP_PASSWORD:?set the Gmail app password}"
: "${ALERT_RECEIVER:?set the temporary alert receiver}"
command -v envsubst >/dev/null || { echo 'Install gettext-base to provide envsubst.' >&2; exit 1; }
envsubst '${MASTER_PRIVATE_IP} ${WORKER_PRIVATE_IP}' < prometheus.yml.tmpl > prometheus.yml
envsubst '${GMAIL_ADDRESS} ${GMAIL_APP_PASSWORD} ${ALERT_RECEIVER}' < alertmanager.yml.tmpl > alertmanager.yml
chmod 600 alertmanager.yml
docker compose up -d
