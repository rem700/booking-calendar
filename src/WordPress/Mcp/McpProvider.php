<?php
/**
 * The connector for the Claude app.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Mcp;

use Shootbook\Admin\View;
use Shootbook\Core\Api\Routes;
use Shootbook\Core\Container;
use Shootbook\Core\ServiceProvider;
use Shootbook\Mcp\McpServer;
use Shootbook\Mcp\OAuth\ClientDirectory;
use Shootbook\Mcp\OAuth\OAuthServer;
use Shootbook\Mcp\OAuth\OAuthStore;
use Shootbook\Plugin;
use Shootbook\WordPress\CrmQueries;
use Shootbook\WordPress\ManualRequest;

/**
 * A remote MCP server with its own OAuth, so the owner adds the site as a custom connector in the
 * Claude app and works with the CRM there, on their own Claude plan.
 */
final class McpProvider implements ServiceProvider {

	/**
	 * Adds the services of this module.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function register( Container $c ): void {
		$c->set( OAuthStore::class, static fn () => new OptionOAuthStore() );
		$c->set( ClientDirectory::class, static fn ( Container $c ) => $c->get( SiteClientDirectory::class ) );
		$c->set(
			OAuthServer::class,
			static fn ( Container $c ) => new OAuthServer(
				$c->get( OAuthStore::class ),
				$c->get( ClientDirectory::class ),
				ConnectorOptions::issuer(),
				ConnectorOptions::mcp_url()
			)
		);
		$c->set(
			McpController::class,
			static fn ( Container $c ) => new McpController(
				$c->get( OAuthServer::class ),
				static function ( bool $writes ) use ( $c ): McpServer {
					$tools = $c->get( SiteTools::class );
					return new McpServer( Plugin::VERSION, SiteTools::INSTRUCTIONS, $tools->tools( $writes ), $tools->prompts() );
				},
				$c->get( View::class )
			)
		);
	}

	/**
	 * Adds the routes and the consent page.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function boot( Container $c ): void {
		add_action( 'rest_api_init', static fn () => $c->get( McpController::class )->register_routes( $c->get( Routes::class ) ) );
		add_action( 'admin_post_bkb_mcp_consent', static fn () => $c->get( McpController::class )->consent() );
		add_action( 'admin_post_nopriv_bkb_mcp_consent', static fn () => auth_redirect() );
		add_action( 'init', static fn () => $c->get( McpController::class )->well_known(), 1 );
	}
}
