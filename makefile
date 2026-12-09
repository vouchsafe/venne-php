SPEC_URL = https://app.vouchsafe.id/openapi/swagger-v2.json

generate:
	curl -fsSL "$(SPEC_URL)" -o swagger-v2-raw.json
	@paths=$$(php -r " \
		\$$s = json_decode(file_get_contents('swagger-v2-raw.json'), true); \
		unset(\$$s['paths']['/risk']); \
		file_put_contents('swagger-v2.json', json_encode(\$$s)); \
		echo count(\$$s['paths']); \
	"); \
	rm -f swagger-v2-raw.json; \
	if [ "$$paths" = "0" ]; then \
		echo "No public v2 endpoints besides POST /risk — leaving src/ unchanged."; \
		exit 0; \
	fi; \
	vendor/bin/jane-openapi generate --config-file=.jane-openapi && \
	php scripts/generate-resources.php swagger-v2.json src/openapi/src 'Venne\OpenAPI' && \
	composer dump-autoload && \
	echo "✅ Regenerated into src/openapi/src"

generate-local:
	@test -n "$(SPEC)" || (echo "Usage: make generate-local SPEC=/path/to/swagger-v2.json" && exit 1)
	@mkdir -p src-local/openapi/src
	@php -r "file_put_contents('.jane-local.php', '<?php return [\"openapi-file\" => \"' . realpath(\"$(SPEC)\") . '\", \"namespace\" => \"Venne\\\\\\\\OpenAPI\", \"directory\" => __DIR__ . \"/src-local/openapi/src\"];');"
	vendor/bin/jane-openapi generate --config-file=.jane-local.php
	php scripts/generate-resources.php "$(SPEC)" src-local/openapi/src 'Venne\OpenAPI'
	@rm -f .jane-local.php
	@echo "✅ Local generation complete in src-local/"
	@echo "Bootstrap in your test script:"
	@echo '  $$loader = require '"'"'vendor/autoload.php'"'"';'
	@echo "  \$$loader->setPsr4('Venne\\\\OpenAPI\\\\', __DIR__ . '/src-local/openapi/src/');"
