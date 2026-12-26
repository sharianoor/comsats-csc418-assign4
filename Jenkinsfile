pipeline {
  agent any
  options { timestamps(); disableConcurrentBuilds() }
  triggers { githubPush() }
  environment {
    K8S_NAMESPACE = 'devops-assign4'
    IMAGE_REPOSITORY = 'shariaa/comsats-csc418-assign4'
  }
  stages {
    stage('Checkout and validate') {
      steps {
        checkout scm
        sh '''
          set -eu
          test -f RESPONSE_DELAY
          DELAY=$(tr -d '[:space:]' < RESPONSE_DELAY)
          case "$DELAY" in ''|*[!0-9]*) echo 'RESPONSE_DELAY must be an integer.' >&2; exit 1;; esac
          [ "$DELAY" -le 60 ] || { echo 'RESPONSE_DELAY must be at most 60.' >&2; exit 1; }
          printf 'Validated RESPONSE_DELAY=%s seconds\\n' "$DELAY"
        '''
      }
    }
    stage('Build and publish image') {
      steps {
        withCredentials([usernamePassword(credentialsId: 'dockerhub-push', usernameVariable: 'DOCKERHUB_USER', passwordVariable: 'DOCKERHUB_TOKEN')]) {
          sh '''
            set -eu
            DELAY=$(tr -d '[:space:]' < RESPONSE_DELAY)
            TAG=$(git rev-parse --short=12 HEAD)
            IMAGE="$IMAGE_REPOSITORY:$TAG"
            printf '%s' "$DOCKERHUB_TOKEN" | docker login --username "$DOCKERHUB_USER" --password-stdin
            docker build --build-arg RESPONSE_DELAY="$DELAY" -t "$IMAGE" -t "$IMAGE_REPOSITORY:latest" -f app/Dockerfile app
            docker push "$IMAGE"
            docker push "$IMAGE_REPOSITORY:latest"
            docker logout
            printf '%s\\n' "$TAG" > .release-image-tag
          '''
        }
      }
    }
    stage('Deploy to K3s') {
      steps {
        withCredentials([
          string(credentialsId: 'assign4-db-password', variable: 'DB_PASSWORD'),
          string(credentialsId: 'assign4-db-root-password', variable: 'MYSQL_ROOT_PASSWORD')
        ]) {
          sh '''
            set -eu
            kubectl apply -f k8s/namespace.yaml
            kubectl -n "$K8S_NAMESPACE" create secret generic database-credentials \\
              --from-literal=app-password="$DB_PASSWORD" \\
              --from-literal=root-password="$MYSQL_ROOT_PASSWORD" \\
              --dry-run=client -o yaml | kubectl apply -f -
            kubectl apply -f k8s/mysql.yaml
            kubectl -n "$K8S_NAMESPACE" rollout status deployment/mysql --timeout=180s
            kubectl apply -f k8s/web.yaml
            TAG=$(cat .release-image-tag)
            kubectl -n "$K8S_NAMESPACE" set image deployment/web web="$IMAGE_REPOSITORY:$TAG"
            kubectl -n "$K8S_NAMESPACE" rollout status deployment/web --timeout=180s
            kubectl -n "$K8S_NAMESPACE" get deployment,service,hpa -o wide
          '''
        }
      }
    }
  }
  post {
    always {
      sh 'docker logout >/dev/null 2>&1 || true'
      archiveArtifacts artifacts: '.release-image-tag', allowEmptyArchive: true
    }
  }
}
