help:
	@echo ""
	@echo "usage: make COMMAND"
	@echo ""
	@echo "Commands:"
	@echo "	cs		The PHP Code Sniffer checker"
	@echo "	csf		The PHP Code Sniffer fixer"
	@echo "	stan	The PHPStan checker"
	@echo "	test-f	Run Feature tests"
	@echo "	test-i	Run Integration tests"
	@echo "	test-u	Run Unit tests"
	@echo "	tests	Run all tests"
	@echo "	ci		Run all checks for CI/CD"
cs:
	vendor/bin/phpcs config database lang app

csf:
	vendor/bin/phpcbf config database lang app
	vendor/bin/php-cs-fixer fix --config=.php-cs-fixer.php

stan:
	./vendor/bin/phpstan --memory-limit=1G

test-u:
	${PHP_FPM} vendor/bin/phpunit -d memory_limit=1G --testsuit Unit $(arg)

test-f:
	${PHP_FPM} vendor/bin/phpunit -d memory_limit=1G --testsuit Feature $(arg)

test-i:
	${PHP_FPM} vendor/bin/phpunit -d memory_limit=1G --testsuit Integration $(arg)

tests: test-f test-i test-u

ci: cs stan test-f test-i test-u
