<?php
/*
Plugin Name: PS Chat
Plugin URI: https://psource.eimen.net/wiki/ps-chat-dokumentation/
Description: Selbstgehosteter Chat für Beiträge, Seiten, Widgets und die Website-Ecke mit Gruppen- und privaten Chats. Optionale Browser-Benachrichtigungen nutzen Push-Dienste der Browserhersteller.
Author: PSOURCE
Version: 1.1.7
Requires PHP: 8.2
Author URI: https://psource.eimen.net/
Text Domain: psource-chat
Domain Path: /languages
*/


// Needs to be set BEFORE loading psource_chat_utilities.php!
//define('CHAT_DEBUG_LOG', 1);

include_once( dirname( __FILE__ ) . '/lib/psource_chat_utilities.php' );
include_once( dirname( __FILE__ ) . '/lib/psource_chat_wpadminbar.php' );

if ( ( ! defined( 'PSOURCE_CHAT_SHORTINIT' ) ) || ( PSOURCE_CHAT_SHORTINIT != true ) ) {
	include_once( dirname( __FILE__ ) . '/lib/psource_chat_widget.php' );
	include_once( dirname( __FILE__ ) . '/lib/psource_chat_buddypress.php' );
}

// Hauptklasse laden
include_once( dirname( __FILE__ ) . '/includes/class-psource-chat-avatar.php' );
include_once( dirname( __FILE__ ) . '/includes/class-psource-chat-emoji.php' );
include_once( dirname( __FILE__ ) . '/includes/class-psource-chat-media.php' );
include_once( dirname( __FILE__ ) . '/includes/class-psource-chat-upload.php' );
include_once( dirname( __FILE__ ) . '/includes/class-psource-chat-ajax.php' );
include_once( dirname( __FILE__ ) . '/includes/class-psource-chat.php' );
include_once( dirname( __FILE__ ) . '/includes/class-psource-chat-privacy.php' );
include_once( dirname( __FILE__ ) . '/includes/class-psource-chat-sanctions.php' );
include_once( dirname( __FILE__ ) . '/includes/class-psource-chat-system.php' );
include_once( dirname( __FILE__ ) . '/includes/class-psource-chat-push-access.php' );
include_once( dirname( __FILE__ ) . '/includes/class-psource-chat-push.php' );



// Lets get things started
$psource_chat = new PSOURCE_Chat();
PSource_Chat_Privacy::boot();
PSource_Chat_Sanctions::boot();
PSource_Chat_System::boot();
PSource_Chat_Push::boot();
register_deactivation_hook( __FILE__, array( 'PSource_Chat_Privacy', 'deactivate' ) );

if ( ! defined( 'PSOURCE_CHAT_SHORTINIT' ) || ! PSOURCE_CHAT_SHORTINIT ) {
	include_once __DIR__ . '/includes/class-psource-chat-support.php';
	PSource_Chat_Support::boot();
	include_once __DIR__ . '/includes/class-psource-chat-reports.php';
	PSource_Chat_Reports::boot();
	register_deactivation_hook( __FILE__, array( 'PSource_Chat_Support', 'deactivate' ) );
}
