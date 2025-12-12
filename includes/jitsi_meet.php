<?php

/**
 * Helper functions for embedding Jitsi Meet
 */

if (!function_exists('getJitsiSettings')) {
    /**
     * Retrieve Jitsi configuration from system settings with sensible defaults
     */
    function getJitsiSettings(): array
    {
        return [
            'domain' => getSystemSetting('jitsi_domain', 'meet.jit.si'),
            'room_prefix' => preg_replace('/[^A-Za-z0-9\-]/', '', getSystemSetting('jitsi_room_prefix', 'CTU-TUTORING-')),
            'toolbar_buttons' => array_filter(array_map('trim', explode(',', getSystemSetting(
                'jitsi_toolbar_buttons',
                'microphone,camera,closedcaptions,desktop,fullscreen,fodeviceselection,hangup,profile,chat,recording,livestreaming,etherpad,sharedvideo,settings,raisehand,videoquality,filmstrip,shortcuts,tileview,downloadfeedback,help,security'
            )))),
            'default_language' => getSystemSetting('jitsi_language', 'en'),
            'prejoin_enabled' => getSystemSetting('jitsi_prejoin', 'false') === 'true',
        ];
    }
}

if (!function_exists('formatJitsiToolbarButtons')) {
    function formatJitsiToolbarButtons(array $buttons): string
    {
        return json_encode(array_values($buttons));
    }
}


