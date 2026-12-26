# Codex prompt: finish CSC418 Assignment 4

Continue Sharia Noor's CSC418 Assignment 4 from this workspace and complete every remaining requirement. Work autonomously on routine, reversible setup. Stop only for identity verification, security approval, an unexpected charge, or a credential entry that requires Sharia to take over. Do not submit the Google Form. Do not claim a check passed unless you ran it and observed the result. Use genuine screenshots and never invent evidence.

## Student and files

- Student: Sharia Noor
- Registration: FA23-BDS-036
- Course: CSC418 DevOps for Cloud Computing
- Read `Assignment-4.pdf` fully, including every grading criterion, before proceeding.
- Workspace: `D:\sem 7\DevOps\devops assign 4`
- Read `ASSIGNMENT4_STATUS.md` for the latest verified state and limitations.
- Prepared assignment files are in `app/`, `k8s/`, `monitoring/`, and `tests/`, plus `Jenkinsfile`, `README.md`, and `RESPONSE_DELAY`.
- Do not modify the separate Assignment 3 repository or its existing live deployment.

## Latest verified infrastructure state

- AWS region: `ap-south-1` (Mumbai).
- Existing master: `i-0d81e923d08e47694`, name `master`, type `m7i-flex.large`, private IP `172.31.38.246`, public Elastic IP `15.207.132.202`.
- Existing worker: `i-0f10d25ae5c5505f6`, name `worker`, type `t3.small`, private IP `172.31.47.127`.
- K3s is active. Both nodes were `Ready` on the latest check. Browser SSH via EC2 Instance Connect succeeded after adding the regional EC2 Instance Connect prefix list to the SSH ingress rules.
- The existing `devops-lab6` namespace is an older lab deployment. Its `:30080` URL returned HTTP 200 but showed “DevOps Terminal Exam.” Leave its resources untouched.
- That older namespace currently has MySQL and web pods, a bound 5 GiB PVC, and an HPA. It does not prove Assignment 4 persistence or tests.
- Master ports `9090` and `3000` had no listeners when checked. Prometheus and Grafana are not running.
- No new EC2 instance was launched. Avoid unnecessary new billable infrastructure; use the existing master/worker unless a real technical need requires another instance. Before any unexpected cost, stop and explain the estimated amount and ask Sharia.
- Docker Desktop was not running. The Docker CLI exists locally, but the daemon was unavailable and expected Docker Desktop executable paths were not found. Find a supported way to build/publish the image (local Docker if available, an authorized remote builder, or the VM after installing Docker). Do not claim it was built or pushed until verified.
- Local `RESPONSE_DELAY` is currently `0`. Ensure it ends at `0` locally, in GitHub, and in the live Assignment 4 release.

## Credential/security recovery

- During diagnostics, the Kubernetes secret's base64-encoded app and root DB values were emitted in terminal output. Treat them as exposed; base64 is reversible.
- An attempted rotation failed before any change: the MySQL admin connection returned `ERROR 1045 Access denied`. Do not assume credentials rotated, and do not print or copy existing secret values again.
- Safely recover DB admin access, rotate both the app and root DB credentials, update Kubernetes secrets and workloads, and verify the app still works. Prefer passing encoded values or reading secrets internally; keep values out of console output, command output, repository, screenshots, report, and shell history. If you cannot rotate safely, say why and leave the live data intact.
- Never put Docker Hub tokens, Gmail App Passwords, Grafana passwords, DB passwords, or rendered alertmanager secrets in Git or the PDF. If an authentication secret must be typed, request computer-use handoff so Sharia can enter it. Do not ask Sharia to paste secrets into chat.

## Complete the remaining assignment

1. Review all workspace files for correctness and fix configuration defects. In particular validate Compose environment requirements, YAML, PromQL, labels, service names, dashboard provisioning, probes, and Jenkins credential IDs. Preserve the original assignment requirements.
2. Create a dedicated Assignment 4 GitHub repository containing the project and root `RESPONSE_DELAY`. Publish all required files. Add `qasimalik@gmail.com` as collaborator if possible and verify the collaborator state. If GitHub requires a security approval for the invite, pause at that exact step and explain what approval is needed.
3. Build and publish `shariaa/comsats-csc418-assign4`. Verify the image is available under the expected tag. Do not use the old `comsats-lab6-php` image as a substitute for the Assignment 4 app.
4. Deploy the Assignment 4 app and MySQL in the dedicated `devops-assign4` namespace. Preserve the old `devops-lab6` deployment. Ensure the app uses the Assignment 4 source, the PVC is Bound, and the app is publicly reachable through NodePort `30080` on the master.
5. Insert a clearly identifiable temporary database record through the Assignment 4 app, delete/recreate the MySQL pod, verify the record remains, then remove the test record if practical. Save genuine evidence of the PVC and persistence check.
6. Verify HPA status and run the required load test. Capture real evidence of scale-up and scale-down; clean up the load generator afterward.
7. Install/run Node Exporter for both nodes. Set up Prometheus, Alertmanager, Blackbox Exporter, and Grafana on the master using the prepared configs or an equivalent validated setup. Verify each public URL and the Prometheus targets/rules.
8. Configure the alert group and required alerts (NodeDown, HighCPUUsage, DatabaseDown via TCP probe, HighPageResponseTime for the homepage) with the brief's thresholds/durations. Configure Gmail SMTP. Test actual email delivery. Use a handoff for the Gmail App Password if needed; never reveal it.
9. Provision the Grafana dashboard titled exactly `FA23-BDS-036 Clustering Monitoring` with the brief's six panels: CPU, memory, disk, network in/out for both nodes, DB probe, and homepage response time. Create a dedicated Viewer account and unique password. Verify Viewer login and use a credential handoff if password entry is required.
10. Set up Jenkins credentials, the GitHub push webhook, and the required pipeline. Verify a GitHub push triggers an actual build, pushes an image, and deploys it. Test `RESPONSE_DELAY=5`, verify the page latency alert and email arrive, then restore/push `RESPONSE_DELAY=0` and verify the final live release is at zero.
11. Capture genuine, readable screenshots for AWS instances, two Ready nodes, app services/PVC/HPA, persistence after restart, load test scaling, monitoring targets/dashboard, Jenkins pipeline, delayed release and recovery, and alert email. Mask secrets in every image.
12. Produce and inspect a submission-ready PDF report with COMSATS logo, student name/registration, genuine screenshots, setup/deployment details, requested code/configurations/commands/PromQL, and test results. Mask all secrets. Include limitations only where a check truly could not be completed. Do not describe unperformed tests as successful.
13. Verify final `RESPONSE_DELAY=0` in the local repo, GitHub default branch, and live Assignment 4 workload.
14. Fill every Google Form field with verified values but leave the form open and unsubmitted:
    - Full Name: `Sharia Noor`
    - Registration Number: `FA23-BDS-036`
    - Web Application URL: verified `http://15.207.132.202:30081` (the older lab app owns NodePort 30080)
    - Prometheus URL: verified `http://15.207.132.202:9090`
    - Grafana URL: verified `http://15.207.132.202:3000`
    - Grafana Viewer username and password: the verified dedicated Viewer credentials
    - Application GitHub Repository URL: the actual published Assignment 4 repository with the instructor collaborator verified
    - Sender Email Configured in Alertmanager: the actual configured Gmail sender
    - Keep the email-record checkbox off unless the brief explicitly requires it.
15. At the end report what was completed, what is still blocked, all verified URLs, the PDF path, the form draft status, and any remaining credential/approval action. Leave the form unsubmitted.

## Existing prepared files

- `app/index.php`, `app/Dockerfile`, `app/init.sql`, `app/.dockerignore`
- `k8s/namespace.yaml`, `k8s/mysql.yaml`, `k8s/web.yaml`
- `monitoring/docker-compose.yml`, Prometheus/Alertmanager templates, alert rules, Blackbox config, Grafana provisioning/dashboard, helper scripts
- `tests/loadgen.yaml`
- `Jenkinsfile`, `README.md`, `RESPONSE_DELAY`

## Operating rules

- Inspect before changing live resources. Keep the existing old lab namespace intact.
- Keep frequent concise progress updates while working.
- Do not expose secrets in output, screenshots, report, code, shell history, or chat.
- Do not submit the Google Form.
- Do not fabricate screenshots, test results, emails, or deployment state.
- If a tool is unavailable, try a reasonable supported alternative and document the concrete blocker rather than silently stopping.
