<?php declare(strict_types=1);

namespace LogTest\Log\Processor;

use Laminas\Http\PhpEnvironment\Request;
use Log\Log\Processor\HttpRequest;
use Log\Log\Processor\JobId;
use Log\Log\Processor\UserId;
use Omeka\Entity\Job;
use Omeka\Entity\User;
use PHPUnit\Framework\TestCase;

class ProcessorTest extends TestCase
{
    public function testUserIdProcessorAddsUserIdToEvent(): void
    {
        $user = $this->createMock(User::class);
        $user->method('getId')->willReturn(42);

        $processor = new UserId($user);
        $event = ['message' => 'test'];
        $result = $processor->process($event);

        $this->assertArrayHasKey('extra', $result);
        $this->assertEquals(42, $result['extra']['userId']);
    }

    public function testUserIdProcessorHandlesNullUser(): void
    {
        $processor = new UserId(null);
        $event = ['message' => 'test'];
        $result = $processor->process($event);

        $this->assertArrayHasKey('extra', $result);
        $this->assertNull($result['extra']['userId']);
    }

    public function testUserIdProcessorPreservesExistingExtra(): void
    {
        $user = $this->createMock(User::class);
        $user->method('getId')->willReturn(5);

        $processor = new UserId($user);
        $event = ['message' => 'test', 'extra' => ['existing' => 'data']];
        $result = $processor->process($event);

        $this->assertEquals('data', $result['extra']['existing']);
        $this->assertEquals(5, $result['extra']['userId']);
    }

    public function testJobIdProcessorAddsJobIdToEvent(): void
    {
        $job = $this->createMock(Job::class);
        $job->method('getId')->willReturn(99);

        $processor = new JobId($job);
        $event = ['message' => 'test'];
        $result = $processor->process($event);

        $this->assertArrayHasKey('extra', $result);
        $this->assertEquals(99, $result['extra']['jobId']);
    }

    public function testJobIdProcessorPreservesExistingExtra(): void
    {
        $job = $this->createMock(Job::class);
        $job->method('getId')->willReturn(7);

        $processor = new JobId($job);
        $event = ['message' => 'test', 'extra' => ['foo' => 'bar']];
        $result = $processor->process($event);

        $this->assertEquals('bar', $result['extra']['foo']);
        $this->assertEquals(7, $result['extra']['jobId']);
    }

    public function testHttpRequestIpIsTruncated(): void
    {
        $this->assertSame('192.168.12.0', HttpRequest::ip('192.168.12.34', HttpRequest::IP_TRUNCATED));
        $this->assertSame('2001:db8:85a3::', HttpRequest::ip('2001:db8:85a3:8d3:1319:8a2e:370:7348', HttpRequest::IP_TRUNCATED));
        $this->assertNull(HttpRequest::ip('invalid', HttpRequest::IP_TRUNCATED));
    }

    public function testHttpRequestIpModes(): void
    {
        $this->assertSame('192.168.12.34', HttpRequest::ip('192.168.12.34', HttpRequest::IP_FULL));
        $this->assertNull(HttpRequest::ip('192.168.12.34', HttpRequest::IP_NONE));
        $this->assertNull(HttpRequest::ip('', HttpRequest::IP_FULL));
    }

    public function testHttpRequestProcessorUsesIpMode(): void
    {
        $request = new Request();
        $request->setServer(new \Laminas\Stdlib\Parameters(['REMOTE_ADDR' => '10.1.2.3']));
        $event = (new HttpRequest($request))->process(['message' => 'test']);
        $this->assertSame('10.1.2.0', $event['extra']['httpRequest']['ip']);
        $event = (new HttpRequest($request, HttpRequest::IP_NONE))->process(['message' => 'test']);
        $this->assertArrayNotHasKey('ip', $event['extra']['httpRequest'] ?? []);
    }
}
