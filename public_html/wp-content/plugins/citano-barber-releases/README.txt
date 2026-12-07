CitanoBarber Release Downloads 1.1.0

Read-only integration for the existing Citano theme download page and Citano Myket
Downloads version label. It overrides only barber_apk in citano_download_links,
using the local downloads/CitanoBarber-release.json written by the Android CD.
The URL uses CitanoBarber.apk?release=VERSION-BUILD. The page version label reads
the JSON version field, independently of the APK filename. Every request reads current local metadata; there
is no persistent version cache, remote request, new password, endpoint or database
write. The barber download page receives no-cache headers.

Metadata must match the app, filename, version, build, tag, checksum syntax and
actual file size. Paths and URLs supplied by metadata cannot redirect elsewhere.
Missing/invalid metadata preserves the previously configured download setting.
Other application links and store links remain unchanged. Deactivation restores
the existing site's configured links without a migration.

Canonical public page: https://citano.ir/download/citanobarber
Producer: CitanoBarber GitHub workflow Publish Android download.
Activation does not rebuild or publish an Android application.
