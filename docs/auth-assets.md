# Authentication rollout

Reuse the original shared PalAI SVG and three homepage illustrations. The fourth scene is an AI-generated illustrative community image. No partnership or live Digital Twin service is implied.

The default signup path works on the existing schema with verification enrollment disabled. To enable enrollment, first review and apply only the additive enrollment migration, then configure a verified sender, HTTPS origin, trusted hosts, managed mail transport and queue worker. Enable the enrollment switch only after testing real delivery in staging. Keep log mail disabled for account links. The local log transport returns an unavailable response for recovery.

Redact reset URLs and signed links from web server logs, enable Secure, HttpOnly and SameSite Lax cookies in production, schedule Laravel tasks for token cleanup, and confirm session revocation across two browsers. Keep the enrollment column on rollback and preserve access checks for previously enrolled accounts. Do not roll back the migration while enrolled rows exist.

Pending release review includes official legal destinations, fluent translations, real email delivery, isolated MySQL lock/concurrency testing and device accessibility checks.
