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
        // The jenkins user reuses the master's Docker Hub login (~jenkins/.docker/config.json).
        sh '''
          set -eu
          DELAY=$(tr -d '[:space:]' < RESPONSE_DELAY)
          TAG=$(git rev-parse --short=12 HEAD)
          IMAGE="$IMAGE_REPOSITORY:$TAG"
          docker build --build-arg RESPONSE_DELAY="$DELAY" -t "$IMAGE" -t "$IMAGE_REPOSITORY:latest" -f app/Dockerfile app
          docker push "$IMAGE"
          docker push "$IMAGE_REPOSITORY:latest"
          printf '%s\\n' "$TAG" > .release-image-tag
        '''
      }
    }
    stage('Deploy to K3s') {
      steps {
        // kubectl uses the K3s kubeconfig copied to ~jenkins/.kube/config.
        // The database-credentials Secret already exists in the namespace and is left as is.
        sh '''
          set -eu
          kubectl apply -f k8s/namespace.yaml
          kubectl apply -f k8s/mysql.yaml
          kubectl -n "$K8S_NAMESPACE" rollout status deployment/mysql --timeout=180s
          kubectl apply -f k8s/web.yaml
          TAG=$(cat .release-image-tag)
          kubectl -n "$K8S_NAMESPACE" set image deployment/web web="$IMAGE_REPOSITORY:$TAG"
          kubectl -n "$K8S_NAMESPACE" rollout status deployment/web --timeout=300s
          kubectl -n "$K8S_NAMESPACE" get deployment,service,hpa -o wide
        '''
      }
    }
  }
  post {
    always {
      archiveArtifacts artifacts: '.release-image-tag', allowEmptyArchive: true
    }
  }
}
