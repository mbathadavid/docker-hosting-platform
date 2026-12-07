# Docker Hosting Platform

Shared Docker infrastructure for hosting multiple applications. Build and test
runtime images centrally so that compatible application images can reuse the
same layers. Each application owns its code, dependency lockfiles, Compose
configuration, and persistent data.

## Shared runtimes and GHCR

The first runtime is PHP 8.3.37 FPM on Debian 13. The source includes the
extension build, production PHP and FPM settings, and a runtime verifier.

Publish tested runtime releases to GitHub Container Registry (GHCR). Give each
release a versioned tag, such as
`ghcr.io/OWNER/php-runtime:8.3.37-r1`, and record its manifest digest.
Applications build from the approved digest. A moving tag like `8.3` can help
people find the release line. Versioned tags and digests give teams a specific
release to test, promote, and roll back to.

## Compose deployments and HTTPS

Deploy each application as a Docker Compose project. Its web service serves
HTTP, and its runtime, database, and other internal services communicate on
private networks. Keep per-environment credentials and persistent data outside
the repository and image.

Use Nginx Proxy Manager as the central reverse proxy and TLS certificate
manager. It routes each public hostname to that application's HTTP service over
a shared proxy network and manages HTTPS certificates. Only the public-facing
HTTP service needs to join the proxy network. PHP-FPM and databases stay on
their application networks.

## Production approvals

The planned release workflow builds and validates an image in GitHub Actions,
then publishes the tested artifact to GHCR. A separate production deployment
job deploys an explicit digest after a designated reviewer approves it in the
protected GitHub Actions environment. Record the deployed digest and retain the
previous one for rollback. Confirm that the chosen GitHub plan and repository
visibility support required environment reviewers before enabling the workflow.

## Build and verify locally

Run these commands from this repository root in a POSIX shell:

```sh
docker buildx build --platform linux/amd64 --load \
  --tag php-runtime:8.3.37-local ./php-runtime
docker run --rm php-runtime:8.3.37-local php-fpm -t
docker run --rm -i php-runtime:8.3.37-local php < php-runtime/verify.php
```

The [copied runtime README](php-runtime/README.md) documents runtime settings,
extended checks, and release versioning. Use the paths above when running its
commands from this repository.

## Repository layout

- `php-runtime/` contains the standalone PHP image and its verification script.
- Future runtime images can each use a top-level directory and a dedicated
  Docker build context.
- Add shared Nginx configuration under `nginx/`, deployment tooling under
  `deploy/`, and platform runbooks under `docs/` as those components are developed.

[Docker Compose](https://docs.docker.com/compose/) ·
[GitHub Container Registry](https://docs.github.com/en/packages/working-with-a-github-packages-registry/working-with-the-container-registry) ·
[Nginx Proxy Manager](https://nginxproxymanager.com/) ·
[GitHub Actions deployment environments](https://docs.github.com/en/actions/how-tos/deploy/configure-and-manage-deployments/manage-environments)
