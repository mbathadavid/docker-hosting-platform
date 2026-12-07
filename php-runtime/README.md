# PHP 8.3 FPM runtime

This image provides PHP 8.3.37 CLI and FPM on Debian 13 for applications with
compatible extension requirements. Build it from this directory as its own
Docker context. The context contains no application source, configuration,
dependencies, or uploads.

## Build

From the repository root:

```sh
docker buildx build --platform linux/amd64 --load \
  --tag php-runtime:8.3.37-local docker-platform/php-runtime
```

Both `FROM` references pin verified registry digests. The builder uses the
official PHP FPM binaries and inherits curl, mbstring, fileinfo, sodium, and
OPcache. It compiles bcmath, GD, intl, mysqli, PDO MySQL, and zip. GD includes
JPEG, PNG, and FreeType. WebP support is disabled. The final stage starts from
Debian slim and copies PHP executables, their extensions, and configuration.
APT installs the linked runtime libraries and the CA bundle. Compilers,
development headers, Git, and Composer stay outside the runtime.

APT resolves packages from Debian Trixie repositories, so rebuilding with the
same base digests can pick up Debian package updates. Record the resolved
package versions and image digest for each release. A dated Debian repository
snapshot is needed for repeatable APT resolution if the platform requires it.

## Run an application

Use this runtime as the final stage of each application image. Copy application
code and its locked production dependencies from a separate dependency builder.
Mount persistent data and grant write access to the application directories that
need it. The FPM master and workers run as `www-data` (UID/GID 33) by default.
App code needs read access. Secrets and site configuration belong to the
deployment. Keep FastCGI port 9000 on a trusted private network.

FPM runs in the foreground and logs to stderr. Override pool capacity through a
later `/usr/local/etc/php-fpm.d/*.conf` file. Apply application-specific memory,
timezone, and upload settings through a later `/usr/local/etc/php/conf.d/*.ini`
file. Production OPcache skips timestamp checks. Replace the containers when
deploying code, or enable timestamp validation in a local bind-mounted setup.

## Verify

Run from the repository root in a POSIX shell. The PHP verifier checks the
extension set, GD features, non-root execution, OPcache settings, and CA bundle.
Use the HTTPS option in a network-enabled environment.

```sh
image=php-runtime:8.3.37-local
docker run --rm "$image" php -v
docker run --rm "$image" php-fpm -t
docker run --rm -i "$image" php < docker-platform/php-runtime/verify.php
docker run --rm -i -e PHP_RUNTIME_VERIFY_HTTPS=1 "$image" php \
  < docker-platform/php-runtime/verify.php

docker run --rm "$image" sh -ec '
  for file in /usr/local/bin/php /usr/local/sbin/php-fpm /usr/local/lib/php/extensions/*/*.so; do
    links=$(ldd "$file")
    printf "%s\n%s\n" "$file" "$links"
    case "$links" in *"not found"*) exit 1 ;; esac
  done
'
```

Start a disposable FPM container to check that it stays running and accepts a
connection on port 9000. The port stays inside the container.

```sh
container=$(docker run --rm -d "$image")
trap 'docker stop "$container" >/dev/null' EXIT
docker exec "$container" php -r '
  for ($attempt = 0; $attempt < 20; $attempt++) {
    if ($socket = @fsockopen("127.0.0.1", 9000, $errno, $error, 1)) {
      fclose($socket);
      exit(0);
    }
    usleep(250000);
  }
  fwrite(STDERR, "FPM did not accept a connection\n");
  exit(1);
'
docker stop "$container"
trap - EXIT
```

## Release to GHCR

Build and test the image once for each supported architecture before publishing.
Publish the tested release under a versioned tag such as
`ghcr.io/OWNER/php-runtime:8.3.37-r1`. Allocate a new revision for changes to
Debian packages, build configuration, or runtime defaults. Keep release tags
fixed by release policy and optionally advance `:8.3` for discovery. Record the
published registry manifest digest and have applications use a reference like
`ghcr.io/OWNER/php-runtime:8.3.37-r1@sha256:<published-digest>`. A local image ID
is different from that registry digest.

The standalone context can stay here while the runtime is being validated.
A dedicated platform repository makes sense once several projects depend on it.
It can own the shared release cadence, patching, and registry permissions,
while application repositories consume pinned releases independently.
