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
            title={__('SaykoAI Header Settings', 'saykoai-engine')}
            initialOpen={false}
        >
            <PanelRow>
                <p>{__('Header template settings will appear here.', 'saykoai-engine')}</p>
            </PanelRow>
        </PanelBody>
    );
};

export default HeaderPanel;
