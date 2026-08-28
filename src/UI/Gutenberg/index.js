/**
 * Gutenberg Integration
 * 
 * Main entry point for Gutenberg blocks and panels.
 * Template Settings moved to theme (saykoai inc/block-support.php).
 */

import { registerPlugin } from '@wordpress/plugins';
import HeaderPanel from './panels/HeaderPanel';

registerPlugin('saykoai-companion', {
    render: () => <HeaderPanel />,
    icon: 'admin-settings',
});
