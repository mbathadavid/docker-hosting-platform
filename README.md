# Docker Hosting Platform

Shared Docker infrastructure for hosting multiple applications. Build and test
runtime images centrally so that compatible application images can reuse the
same layers. Each application owns its code, dependency lockfiles, Compose
configuration, and persistent data.

## Shared runtimes and GHCR

The first runtime is PHP 8.3.37 FPM on Debian 13. The source includes the
extension build, production PHP and FPM settings, and a runtime verifier.

The [PHP runtime workflow](.github/workflows/php-runtime.yml) runs for pull
requests targeting `main`, pushes to `main`, and pushed release tags matching
`php-runtime-v*`. It builds the Linux AMD64 image from `php-runtime/Dockerfile`,
compares the installed PHP version with the workflow's expected patch version,
checks the FPM configuration, and streams `php-runtime/verify.php` into the
built container to check required extensions and runtime settings.

### Release and pull

Publish from a reviewed commit on `main` with a tag in the form
`php-runtime-vMAJOR.MINOR.PATCH`. For the first release, run:

```sh
git switch main
git pull --ff-only origin main
git tag -a php-runtime-v1.0.0 -m "Release PHP runtime v1.0.0"
git push origin refs/tags/php-runtime-v1.0.0
```

The publishing job runs only after validation succeeds on a release tag. It
publishes the same image that validation tested and authenticates with the
workflow's built-in `GITHUB_TOKEN`. A tag such as `php-runtime-v1.0.0` publishes
two tags on `ghcr.io/mbathadavid/php-runtime`:

- `8.3.37-v1.0.0`
- `sha-<first 12 characters of the commit SHA>`

The workflow publishes version and commit tags only. It checks both tags before
pushing and refuses to overwrite an existing tag. Release from a new commit
with a new release tag, and record the published manifest digest for deployments
and rollback. New GHCR packages are private by default.

From a Docker client authenticated to GHCR with package read access, run:

```sh
docker pull ghcr.io/mbathadavid/php-runtime:8.3.37-v1.0.0
```

Applications should pin the resulting manifest digest for reproducible builds
and rollbacks.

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

Runtime publication and production deployment are separate. A future production
deployment job will deploy an explicit digest after a designated reviewer
approves it in a protected GitHub Actions environment. Record the deployed digest and retain the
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

The [runtime README](php-runtime/README.md) documents runtime settings and
extended checks. Use the paths and GHCR release procedure in this README for
the standalone repository.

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
