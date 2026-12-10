<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Discourse\Tests\Controller;

use OCA\Discourse\AuditLog\Operation;
use OCA\Discourse\Controller\ConfigController;
use OCA\Discourse\Service\DiscourseAPIService;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IAppConfig;
use OCP\IConfig;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use OCP\Security\ICrypto;
use phpseclib3\Crypt\RSA;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ConfigControllerTest extends TestCase {
	private IConfig&MockObject $config;
	private IAppConfig&MockObject $appConfig;
	private DiscourseAPIService&MockObject $apiService;
	private ConfigController $controller;
	/** @var list<CriticalActionPerformedEvent> */
	private array $events = [];

	protected function setUp(): void {
		parent::setUp();
		$this->config = $this->createMock(IConfig::class);
		$this->appConfig = $this->createMock(IAppConfig::class);
		$this->apiService = $this->createMock(DiscourseAPIService::class);
		$urlGenerator = $this->createMock(IURLGenerator::class);
		$urlGenerator->method('linkToRoute')->willReturn('/settings');
		$eventDispatcher = $this->createMock(IEventDispatcher::class);
		$eventDispatcher->method('dispatchTyped')->willReturnCallback(function (object $event): void {
			$this->events[] = $event;
		});
		$this->controller = new ConfigController(
			'integration_discourse',
			$this->createMock(IRequest::class),
			$this->config,
			$this->appConfig,
			$this->createMock(ICrypto::class),
			$urlGenerator,
			$this->createMock(IL10N::class),
			$this->apiService,
			'alice',
			$eventDispatcher,
		);
	}

	public function testDisconnectIsLogged(): void {
		$this->controller->setSensitiveConfig(['token' => '']);

		$this->assertEvent(Operation::AccountDisconnected, 'Discourse account of user %s was disconnected', ['userId' => 'alice']);
	}

	public function testOauthConnectionIsLogged(): void {
		$privateKey = RSA::createKey(1024);
		$this->appConfig->method('getValueString')->willReturn($privateKey->toString('PKCS1'));
		$this->config->method('getUserValue')->willReturnMap([
			['alice', 'integration_discourse', 'nonce', '', 'nonce1'],
			['alice', 'integration_discourse', 'url', '', 'https://discourse.example.com'],
			['alice', 'integration_discourse', 'user_name', '', 'alice_d'],
		]);
		$this->apiService->method('request')->willReturn(['current_user' => ['id' => 3, 'username' => 'alice_d']]);
		$payload = $privateKey->getPublicKey()->withPadding(RSA::ENCRYPTION_PKCS1)->encrypt(json_encode(['nonce' => 'nonce1', 'key' => 'apikey']));

		$this->controller->oauthRedirect(base64_encode($payload));

		$this->assertEvent(Operation::AccountConnected, 'Discourse account %s on %s was connected for user %s', [
			'externalUserName' => 'alice_d',
			'discourseUrl' => 'https://discourse.example.com',
			'userId' => 'alice',
		]);
	}

	public function testInvalidPayloadIsNotLogged(): void {
		$this->controller->oauthRedirect('');

		$this->assertSame([], $this->events);
	}

	/**
	 * @param array<string, string|int> $parameters
	 */
	private function assertEvent(Operation $operation, string $message, array $parameters): void {
		$this->assertCount(1, $this->events);
		$event = $this->events[0];
		$this->assertSame($message, $event->getLogMessage());
		$this->assertSame($parameters, $event->getParameters());
		if (method_exists($event, 'getOperation')) {
			$this->assertSame($operation->value, $event->getOperation());
		}
	}
}
