<?php
/**
 * Tests of the MCP server.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Mcp;

use PHPUnit\Framework\TestCase;
use Shootbook\Mcp\McpServer;
use Shootbook\Mcp\Prompt;
use Shootbook\Mcp\Tool;
use Shootbook\Mcp\ToolError;
use Shootbook\Mcp\ToolResult;

/**
 * JSON-RPC answers: initialize, lists, calls, errors and notifications.
 */
final class McpServerTest extends TestCase {

	private function server(): McpServer {
		$echo   = new class() implements Tool {
			public function name(): string {
				return 'echo';
			}
			public function title(): string {
				return 'Echo';
			}
			public function description(): string {
				return 'Says it back.';
			}
			public function input_schema(): array {
				return array(
					'type'       => 'object',
					'properties' => array( 'text' => array( 'type' => 'string' ) ),
				);
			}
			public function read_only(): bool {
				return true;
			}
			public function call( array $args ): ToolResult {
				if ( ! isset( $args['text'] ) ) {
					throw new ToolError( 'text is required' );
				}
				return new ToolResult( (string) $args['text'], array( 'text' => $args['text'] ) );
			}
		};
		$prompt = new class() implements Prompt {
			public function name(): string {
				return 'hello';
			}
			public function title(): string {
				return 'Hello';
			}
			public function description(): string {
				return 'Greets.';
			}
			public function arguments(): array {
				return array(
					array(
						'name'        => 'who',
						'description' => 'Whom',
						'required'    => true,
					),
				);
			}
			public function text( array $args ): string {
				return 'Hello ' . $args['who'];
			}
		};
		return new McpServer( '2.12.0', 'Use the tools.', array( $echo ), array( $prompt ) );
	}

	/**
	 * The answer to a message, which must be there.
	 *
	 * @param McpServer            $s   The server.
	 * @param array<string, mixed> $msg The message.
	 * @return array<string, mixed>
	 */
	private function rpc( McpServer $s, array $msg ): array {
		$r = $s->handle( $msg );
		$this->assertIsArray( $r );
		return $r;
	}

	/**
	 * A request.
	 *
	 * @param string               $method The method.
	 * @param array<string, mixed> $params The parameters.
	 * @param int                  $id     The id.
	 * @return array<string, mixed>
	 */
	private static function req( string $method, array $params = array(), int $id = 1 ): array {
		return array(
			'jsonrpc' => '2.0',
			'id'      => $id,
			'method'  => $method,
			'params'  => $params,
		);
	}

	public function test_initialize_agrees_on_a_version(): void {
		$r = $this->rpc( $this->server(), self::req( 'initialize', array( 'protocolVersion' => '2025-06-18' ) ) );
		$this->assertSame( '2025-06-18', $r['result']['protocolVersion'] );
		$this->assertSame( 'shootbook', $r['result']['serverInfo']['name'] );
		$this->assertArrayHasKey( 'tools', $r['result']['capabilities'] );
		$this->assertSame( 'Use the tools.', $r['result']['instructions'] );
		$r = $this->rpc( $this->server(), self::req( 'initialize', array( 'protocolVersion' => '1999-01-01' ) ) );
		$this->assertSame( McpServer::VERSIONS[0], $r['result']['protocolVersion'] );
	}

	public function test_notifications_get_no_answer(): void {
		$this->assertNull(
			$this->server()->handle(
				array(
					'jsonrpc' => '2.0',
					'method'  => 'notifications/initialized',
				)
			)
		);
	}

	public function test_tools_are_listed_with_hints_and_called(): void {
		$s    = $this->server();
		$list = $this->rpc( $s, self::req( 'tools/list' ) )['result']['tools'];
		$this->assertSame( 'echo', $list[0]['name'] );
		$this->assertTrue( $list[0]['annotations']['readOnlyHint'] );
		$r = $this->rpc(
			$s,
			self::req(
				'tools/call',
				array(
					'name'      => 'echo',
					'arguments' => array( 'text' => 'hi' ),
				)
			)
		)['result'];
		$this->assertFalse( $r['isError'] );
		$this->assertSame( 'hi', $r['content'][0]['text'] );
		$this->assertSame( array( 'text' => 'hi' ), $r['structuredContent'] );
	}

	public function test_a_failing_tool_answers_with_is_error_and_an_unknown_one_with_an_error(): void {
		$s = $this->server();
		$r = $this->rpc( $s, self::req( 'tools/call', array( 'name' => 'echo' ) ) )['result'];
		$this->assertTrue( $r['isError'] );
		$this->assertSame( 'text is required', $r['content'][0]['text'] );
		$e = $this->rpc( $s, self::req( 'tools/call', array( 'name' => 'nope' ) ) );
		$this->assertSame( -32602, $e['error']['code'] );
		$this->assertSame( -32601, $this->rpc( $s, self::req( 'sampling/whatever' ) )['error']['code'] );
		$this->assertSame( -32600, $this->rpc( $s, array( 'id' => 1 ) )['error']['code'] );
	}

	public function test_prompts_are_filled_and_check_required_arguments(): void {
		$s = $this->server();
		$this->assertSame( 'hello', $this->rpc( $s, self::req( 'prompts/list' ) )['result']['prompts'][0]['name'] );
		$r = $this->rpc(
			$s,
			self::req(
				'prompts/get',
				array(
					'name'      => 'hello',
					'arguments' => array( 'who' => 'Kate' ),
				)
			)
		)['result'];
		$this->assertSame( 'Hello Kate', $r['messages'][0]['content']['text'] );
		$this->assertSame( -32602, $this->rpc( $s, self::req( 'prompts/get', array( 'name' => 'hello' ) ) )['error']['code'] );
	}
}
