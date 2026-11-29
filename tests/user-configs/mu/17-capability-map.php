<?php
/**
 * Config 17 snippet: a support role sees entries without being an administrator.
 *
 * - formwright_view_entries is mapped to the custom capability "fw_support_desk"; the role "fw_support" has it.
 * - formwright_edit_entries is mapped to the same capability (a support agent may mark entries read or starred); delete, settings and the rest stay with administrators.
 * - Administrators keep access to entries: a user_has_cap filter gives "fw_support_desk" to anyone who can manage options.
 * - Three entries Formwright must ignore: a Formwright capability as the target, a value that is not a capability name, and a key Formwright does not define.
 *
 * The roles in the database are not touched (C-8.4).
 *
 * @package Formwright
 */

add_filter(
	'formwright_capability_map',
	static function ( $map ) {
		$map['formwright_view_entries']    = 'fw_support_desk';
		$map['formwright_edit_entries']    = 'fw_support_desk';
		$map['formwright_manage_settings'] = 'formwright_view_entries'; // A Formwright capability as the target: ignored.
		$map['formwright_export_entries']  = 'not a capability!'; // Not a capability name: ignored.
		$map['formwright_unknown']         = 'manage_options'; // Not a Formwright capability: ignored.
		return $map;
	}
);

add_filter(
	'user_has_cap',
	static function ( $allcaps ) {
		if ( ! empty( $allcaps['manage_options'] ) ) {
			$allcaps['fw_support_desk'] = true;
		}
		return $allcaps;
	}
);
