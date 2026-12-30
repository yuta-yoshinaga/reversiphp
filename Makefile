.PHONY: run test install lint hooks-test check shared-page coverage

PORT ?= 8080

run:
	PORT=$(PORT) bash .claude/scripts/serve.sh

test:
	bash .claude/scripts/run-tests.sh

install:
	bash .claude/scripts/composer.sh install

lint:
	bash .claude/scripts/lint.sh

hooks-test:
	@for t in .claude/hooks/*.test.sh .agents/hooks/*.test.sh; do bash "$$t" || exit $$?; done

check: lint test hooks-test

shared-page:
	bash .claude/scripts/shared-page.sh check

coverage:
	bash .claude/scripts/coverage.sh
