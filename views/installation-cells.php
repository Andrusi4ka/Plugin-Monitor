<?php
/**
 * A plugin on a site, one cell for each thing to watch: its version against
 * the newest; active, not active (since when switched off, or first seen
 * so) or deleted (when); the site's last report, marked when it is silent;
 * who may use it per role, administrators first. A deleted one has no
 * version to update nor users.
 *
 * @package Plugin_Monitor
 *
 * @var object $installation Plugin_Monitor_Site_Query::installations().
 * @var string $latest       The plugin's newest version.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$deleted = 'deleted' === $installation->status;
$access  = $deleted ? null : json_decode( (string) $installation->access, true );
$access  = is_array( $access ) ? $access : array();
uksort(
	$access,
	function ( $a, $b ) {
		return ( 'administrator' !== $a ) - ( 'administrator' !== $b ) ?: strcmp( $a, $b );
	}
);
?>
<td>
	<?php if ( $deleted ) : ?>
		—
	<?php elseif ( Plugin_Monitor_Plugins::is_outdated( $installation, $latest ) ) : ?>
		<span class="plugin-monitor-tag plugin-monitor-tag--warn"><?php esc_html_e( 'Needs an update', 'plugin-monitor' ); ?></span>
	<?php else : ?>
		<span class="plugin-monitor-tag plugin-monitor-tag--good"><?php esc_html_e( 'Up to date', 'plugin-monitor' ); ?></span>
	<?php endif; ?>
</td>
<td>
	<?php if ( $deleted ) : ?>
		<span class="plugin-monitor-tag plugin-monitor-tag--deleted">
			<?php
			/* translators: %s: date. */
			printf( esc_html__( 'Deleted on %s', 'plugin-monitor' ), Plugin_Monitor_Time::day( $installation->status_changed ? $installation->status_changed : $installation->first_seen ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there.
			?>
		</span>
	<?php elseif ( 'inactive' === $installation->status ) : ?>
		<span class="plugin-monitor-tag plugin-monitor-tag--off">
			<?php
			/* translators: %s: date. */
			printf( esc_html__( 'Not active since %s', 'plugin-monitor' ), Plugin_Monitor_Time::day( $installation->status_changed ? $installation->status_changed : $installation->first_seen ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there.
			?>
		</span>
	<?php else : ?>
		<span class="plugin-monitor-tag plugin-monitor-tag--active"><?php esc_html_e( 'Active', 'plugin-monitor' ); ?></span>
	<?php endif; ?>
</td>
<td>
	<?php if ( Plugin_Monitor_Site_Query::is_silent( $installation ) ) : ?>
		<span class="plugin-monitor-tag plugin-monitor-tag--bad">
			<?php
			/* translators: %s: date of the last report. */
			printf( esc_html__( 'No contact since %s', 'plugin-monitor' ), Plugin_Monitor_Time::day( $installation->last_seen ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there.
			?>
		</span>
	<?php else : ?>
		<?php echo Plugin_Monitor_Time::day( $installation->last_seen ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped there. ?>
	<?php endif; ?>
</td>
<td>
	<?php if ( ! $access ) : ?>
		—
	<?php endif; ?>
	<?php foreach ( $access as $role => $users ) : ?>
		<div>
			<?php echo esc_html( Plugin_Monitor_Labels::role( $role ) . ': ' . number_format_i18n( $users ) ); ?>
		</div>
	<?php endforeach; ?>
</td>
