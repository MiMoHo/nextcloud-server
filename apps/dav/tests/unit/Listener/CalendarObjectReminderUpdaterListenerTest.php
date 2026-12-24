<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\DAV\Tests\unit\Listener;

use OCA\DAV\CalDAV\CalDavBackend;
use OCA\DAV\CalDAV\Reminder\Backend as ReminderBackend;
use OCA\DAV\CalDAV\Reminder\ReminderService;
use OCA\DAV\Events\CalendarRestoredEvent;
use OCA\DAV\Events\CalendarUpdatedEvent;
use OCA\DAV\Listener\CalendarObjectReminderUpdaterListener;
use OCP\EventDispatcher\Event;
use OCP\User\Events\UserConfigChangedEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\LoggerInterface;
use Test\TestCase;

class CalendarObjectReminderUpdaterListenerTest extends TestCase {
	private const string TIMEZONE = '{urn:ietf:params:xml:ns:caldav}calendar-timezone';
	private const string DELETED_AT = '{http://nextcloud.com/ns}deleted-at';

	private ReminderBackend&MockObject $reminderBackend;
	private ReminderService&MockObject $reminderService;
	private CalDavBackend&MockObject $calDavBackend;
	private LoggerInterface&MockObject $logger;
	private CalendarObjectReminderUpdaterListener $listener;

	protected function setUp(): void {
		parent::setUp();

		$this->reminderBackend = $this->createMock(ReminderBackend::class);
		$this->reminderService = $this->createMock(ReminderService::class);
		$this->calDavBackend = $this->createMock(CalDavBackend::class);
		$this->logger = $this->createMock(LoggerInterface::class);
		$this->listener = new CalendarObjectReminderUpdaterListener(
			$this->reminderBackend,
			$this->reminderService,
			$this->calDavBackend,
			$this->logger,
		);

		$this->calDavBackend->method('getCalendarObjects')
			->willReturnCallback(fn (int $calendarId): array => [['uri' => "$calendarId-a.ics"], ['uri' => "$calendarId-b.ics"]]);
		$this->calDavBackend->method('getCalendarObject')
			->willReturnCallback(fn (int $calendarId, string $uri): array => ['calendarid' => $calendarId, 'uri' => $uri]);
		$this->calDavBackend->method('getUsersOwnCalendars')
			->with('principals/users/alice')
			->willReturn([
				['id' => '1', self::TIMEZONE => null, self::DELETED_AT => null],
				['id' => '2', self::TIMEZONE => 'BEGIN:VCALENDAR', self::DELETED_AT => null],
				['id' => '3', self::TIMEZONE => null, self::DELETED_AT => 1675468800],
				['id' => '4', self::TIMEZONE => null, self::DELETED_AT => null],
			]);
	}

	public static function provideEvents(): array {
		return [
			'calendar restored' => [new CalendarRestoredEvent(7, [], []), ['7-a.ics', '7-b.ics']],
			'calendar timezone changed' => [new CalendarUpdatedEvent(7, [], [], [self::TIMEZONE => 'BEGIN:VCALENDAR']), ['7-a.ics', '7-b.ics']],
			'calendar timezone removed' => [new CalendarUpdatedEvent(7, [], [], [self::TIMEZONE => null]), ['7-a.ics', '7-b.ics']],
			'calendar renamed' => [new CalendarUpdatedEvent(7, [], [], ['{DAV:}displayname' => 'Work']), []],
			'user timezone changed' => [new UserConfigChangedEvent('alice', 'core', 'timezone', 'Europe/Berlin'), ['1-a.ics', '1-b.ics', '4-a.ics', '4-b.ics']],
			'user language changed' => [new UserConfigChangedEvent('alice', 'core', 'lang', 'de'), []],
			'timezone of an app changed' => [new UserConfigChangedEvent('alice', 'calendar', 'timezone', 'Europe/Berlin'), []],
		];
	}

	#[DataProvider('provideEvents')]
	public function testRecalculatesReminders(Event $event, array $expectedUris): void {
		$uris = [];
		$this->reminderService->method('onCalendarObjectEdit')
			->willReturnCallback(function (array $objectData) use (&$uris): void {
				$uris[] = $objectData['uri'];
			});
		$this->logger->expects(self::never())->method('error');

		$this->listener->handle($event);

		self::assertSame($expectedUris, $uris);
	}

	public function testFailedRecalculationDoesNotAbortTheChange(): void {
		$this->reminderService->method('onCalendarObjectEdit')->willThrowException(new \Exception('broken event'));
		$this->logger->expects(self::exactly(2))->method('error');

		$this->listener->handle(new CalendarUpdatedEvent(7, [], [], [self::TIMEZONE => null]));
		$this->listener->handle(new UserConfigChangedEvent('alice', 'core', 'timezone', 'Europe/Berlin'));
	}
}
