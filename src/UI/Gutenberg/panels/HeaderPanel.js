/**
 * Header Panel
 * 
 * Gutenberg panel for header template settings
 */

import { PanelBody, PanelRow } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

const HeaderPanel = () => {
    return (
        <PanelBody
            title={__('SaykoAI Header Settings', 'saykoai-companion')}
            initialOpen={false}
        >
            <PanelRow>
                <p>{__('Header template settings will appear here.', 'saykoai-companion')}</p>
            </PanelRow>
        </PanelBody>
    );
};

export default HeaderPanel;
