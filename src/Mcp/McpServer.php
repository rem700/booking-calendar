<?php
/**
 * The Model Context Protocol server of the connector.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Mcp;

use Throwable;

/**
 * Answers JSON-RPC messages of MCP (Streamable HTTP, JSON answers, no sessions): initialize, ping,
 * tools and prompts. It knows nothing of HTTP or OAuth: the caller has already checked the token.
 */
final class McpServer {

	/** Protocol versions this server speaks, newest first. */
	public const VERSIONS = array( '2025-11-25', '2025-06-18', '2025-03-26' );

	/**
	 * Tools by name.
	 *
	 * @var array<string, Tool>
	 */
	private array $tools = array();

	/**
	 * Prompts by name.
	 *
	 * @var array<string, Prompt>
	 */
	private array $prompts = array();

	/**
	 * A server.
	 *
	 * @param string       $version      The plugin's version.
	 * @param string       $instructions What Claude is told about the server.
	 * @param list<Tool>   $tools        The tools that may be called.
	 * @param list<Prompt> $prompts      The prompts.
	 */
	public function __construct( private readonly string $version, private readonly string $instructions, array $tools, array $prompts ) {
		foreach ( $tools as $t ) {
			$this->tools[ $t->name() ] = $t;
		}
		foreach ( $prompts as $p ) {
			$this->prompts[ $p->name() ] = $p;
		}
	}

	/**
	 * The answer to one message.
	 *
	 * @param mixed $msg The decoded JSON body.
	 * @return array<string, mixed>|null The JSON-RPC answer, or null for a notification or an answer.
	 */
	public function handle( mixed $msg ): ?array {
		if ( ! is_array( $msg ) || array_is_list( $msg ) || ( $msg['jsonrpc'] ?? '' ) !== '2.0' ) {
			return self::error( null, -32600, 'Invalid Request' );
		}
		if ( ! isset( $msg['method'] ) ) {
			return null; // An answer from the client: nothing to do.
		}
		$has_id = array_key_exists( 'id', $msg );
		$id     = $has_id ? $msg['id'] : null;
		$params = is_array( $msg['params'] ?? null ) ? $msg['params'] : array();
		if ( ! $has_id ) {
			return null; // A notification, like notifications/initialized.
		}
		try {
			$result = match ( (string) $msg['method'] ) {
				'initialize'   => $this->initialize( $params ),
				'ping'         => new \stdClass(),
				'tools/list'   => array( 'tools' => array_map( array( $this, 'describe_tool' ), array_values( $this->tools ) ) ),
				'tools/call'   => $this->call( $params ),
				'prompts/list' => array( 'prompts' => array_map( array( $this, 'describe_prompt' ), array_values( $this->prompts ) ) ),
				'prompts/get'  => $this->prompt( $params ),
				'resources/list' => array( 'resources' => array() ),
				'resources/templates/list' => array( 'resourceTemplates' => array() ),
				default        => null,
			};
		} catch ( ToolError $e ) {
			return self::error( $id, -32602, $e->getMessage() );
		}
		if ( null === $result ) {
			return self::error( $id, -32601, 'Method not found' );
		}
		return array(
			'jsonrpc' => '2.0',
			'id'      => $id,
			'result'  => $result,
		);
	}

	/**
	 * The answer to initialize.
	 *
	 * @param array<string, mixed> $params The client's parameters.
	 * @return array<string, mixed>
	 */
	private function initialize( array $params ): array {
		$asked = (string) ( $params['protocolVersion'] ?? '' );
		return array(
			'protocolVersion' => in_array( $asked, self::VERSIONS, true ) ? $asked : self::VERSIONS[0],
			'capabilities'    => array(
				'tools'   => array( 'listChanged' => false ),
				'prompts' => array( 'listChanged' => false ),
			),
			'serverInfo'      => array(
				'name'    => 'shootbook',
				'title'   => 'Shootbook',
				'version' => $this->version,
			),
			'instructions'    => $this->instructions,
		);
	}

	/**
	 * How a tool is listed.
	 *
	 * @param Tool $t The tool.
	 * @return array<string, mixed>
	 */
	private function describe_tool( Tool $t ): array {
		return array(
			'name'        => $t->name(),
			'title'       => $t->title(),
			'description' => $t->description(),
			'inputSchema' => $t->input_schema(),
			'annotations' => array(
				'title'           => $t->title(),
				'readOnlyHint'    => $t->read_only(),
				'destructiveHint' => false,
				'idempotentHint'  => $t->read_only(),
				'openWorldHint'   => false,
			),
		);
	}

	/**
	 * How a prompt is listed.
	 *
	 * @param Prompt $p The prompt.
	 * @return array<string, mixed>
	 */
	private function describe_prompt( Prompt $p ): array {
		return array(
			'name'        => $p->name(),
			'title'       => $p->title(),
			'description' => $p->description(),
			'arguments'   => $p->arguments(),
		);
	}

	/**
	 * Calls a tool. A failure inside the tool is an answer with isError, so Claude can read it.
	 *
	 * @param array<string, mixed> $params Name and arguments.
	 * @return array<string, mixed>
	 * @throws ToolError When there is no such tool.
	 */
	private function call( array $params ): array {
		$tool = $this->tools[ (string) ( $params['name'] ?? '' ) ] ?? null;
		if ( ! $tool ) {
			throw new ToolError( 'Unknown tool: ' . (string) ( $params['name'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- a message for Claude, not HTML.
		}
		$args = is_array( $params['arguments'] ?? null ) ? $params['arguments'] : array();
		try {
			return $tool->call( $args )->to_array();
		} catch ( ToolError $e ) {
			return ( new ToolResult( $e->getMessage(), null, true ) )->to_array();
		} catch ( Throwable $e ) {
			return ( new ToolResult( 'The site could not do this: ' . $e->getMessage(), null, true ) )->to_array();
		}
	}

	/**
	 * A prompt filled with the arguments.
	 *
	 * @param array<string, mixed> $params Name and arguments.
	 * @return array<string, mixed>
	 * @throws ToolError When there is no such prompt or the arguments are wrong.
	 */
	private function prompt( array $params ): array {
		$p = $this->prompts[ (string) ( $params['name'] ?? '' ) ] ?? null;
		if ( ! $p ) {
			throw new ToolError( 'Unknown prompt: ' . (string) ( $params['name'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- a message for Claude, not HTML.
		}
		$args = array();
		foreach ( (array) ( $params['arguments'] ?? array() ) as $k => $v ) {
			$args[ (string) $k ] = is_scalar( $v ) ? (string) $v : '';
		}
		foreach ( $p->arguments() as $a ) {
			if ( $a['required'] && '' === trim( $args[ $a['name'] ] ?? '' ) ) {
				throw new ToolError( 'Missing argument: ' . $a['name'] ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- a message for Claude, not HTML.
			}
		}
		return array(
			'description' => $p->description(),
			'messages'    => array(
				array(
					'role'    => 'user',
					'content' => array(
						'type' => 'text',
						'text' => $p->text( $args ),
					),
				),
			),
		);
	}

	/**
	 * A JSON-RPC error.
	 *
	 * @param mixed  $id      The message id.
	 * @param int    $code    The error code.
	 * @param string $message What is wrong.
	 * @return array<string, mixed>
	 */
	public static function error( mixed $id, int $code, string $message ): array {
		return array(
			'jsonrpc' => '2.0',
			'id'      => $id,
			'error'   => array(
				'code'    => $code,
				'message' => $message,
			),
		);
	}
}
