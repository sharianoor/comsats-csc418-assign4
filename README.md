# CSC418 Assignment 4 - Sharia Noor

**Registration:** FA23-BDS-036  
**Course:** CSC418 DevOps for Cloud Computing  
**Region:** ap-south-1 (Mumbai)

This project deploys the Assignment 3 PHP/MySQL student-management application to a two-node K3s cluster. The repository-root `RESPONSE_DELAY` file controls a demonstration delay used by the Jenkins pipeline and the Prometheus page-response alert.

## Repository and deployment layout

- `app/` contains the application source and Dockerfile. It reads database credentials from environment variables and `RESPONSE_DELAY` from the image environment.
- `k8s/` contains the namespace, persistent MySQL deployment and NodePort services, web deployment, and CPU HPA.
- `monitoring/` contains Prometheus scrape and alert rules, Blackbox configuration, Alertmanager template, Docker Compose, Grafana provisioning, and six-panel dashboard.
- `Jenkinsfile` validates the delay, builds and pushes an immutable Docker Hub tag, then deploys the new image to K3s.
- `tests/loadgen.yaml` provides parallel HTTP traffic for HPA verification.

## Secrets

Never commit `.env`, the rendered `monitoring/alertmanager.yml`, database passwords, Gmail app passwords, Docker Hub tokens, or Grafana passwords. Jenkins stores registry and database values as credentials. SMTP values are expanded from a private environment file on the master. Only masked placeholders belong in the report.

## Infrastructure checklist

1. Reuse the existing `master` and `worker` instances in `ap-south-1`; the master is configured as `m7i-flex.large` (2 vCPU, 8 GiB) to satisfy the memory requirement, and the worker remains `t3.small`. Elastic IP `15.207.132.202` is attached to master.
2. Install K3s server and agent. Keep K3s control-plane and node-exporter traffic within the instance security group.
3. Install Docker Engine on both nodes. Run Node Exporter on port 9100 on both nodes.
4. Build and push `shariaa/comsats-csc418-assign4` from the Jenkins pipeline. Store Docker Hub and database credentials in Jenkins.
5. Configure public endpoints: app `:30081` (the existing lab reserves `30080`), Prometheus `:9090`, Grafana `:3000`; open only the needed ports. Configure the GitHub push webhook to Jenkins at `/github-webhook/`.
6. Render monitoring templates on master with private IPs and Gmail credentials, then run `docker compose up -d` from `monitoring/`.
7. Provision a Grafana Viewer, verify PVC data after deleting/recreating the MySQL pod, and run the load test.
8. Push `RESPONSE_DELAY=5`, verify `HighPageResponseTime` and its email, then push `RESPONSE_DELAY=0` and verify the live page and file return to zero.

## Important commands

```bash
# On master: add a worker after installing K3s server
sudo systemctl is-active k3s
sudo kubectl get nodes -o wide

# Create the database secret without writing its values to a YAML file
kubectl -n devops-assign4 create secret generic database-credentials \
  --from-literal=app-password="$DB_PASSWORD" \
  --from-literal=root-password="$MYSQL_ROOT_PASSWORD" --dry-run=client -o yaml | kubectl apply -f -

# Deploy the database, web service, and HPA
kubectl apply -f k8s/namespace.yaml
kubectl apply -f k8s/mysql.yaml -f k8s/web.yaml
kubectl -n devops-assign4 rollout status deployment/mysql
kubectl -n devops-assign4 rollout status deployment/web
kubectl -n devops-assign4 get pods -o wide
kubectl -n devops-assign4 get pvc,service,hpa

# Database persistence check: insert a uniquely named record, delete the MySQL pod,
# wait for its replacement, then query the same record and confirm the PVC is Bound.
kubectl -n devops-assign4 delete pod -l app=mysql
kubectl -n devops-assign4 rollout status deployment/mysql

# Load-test and observe HPA scale-up / scale-down
kubectl apply -f tests/loadgen.yaml
kubectl -n devops-assign4 get hpa -w
kubectl -n devops-assign4 get pods -o wide -w
kubectl -n devops-assign4 delete -f tests/loadgen.yaml

# Prometheus / Grafana containers on master
cd monitoring
./render-configs.sh

# Confirm the release setting is restored before submission.
cat RESPONSE_DELAY
```

## Alert names

The Prometheus rule group is `webapp-alerts` and contains `NodeDown`, `HighCPUUsage`, `DatabaseDown`, and `HighPageResponseTime`. See `monitoring/alerts.yml` for their expressions and `for` durations.
