<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\CustomerSignInPasskey\ViewModel;

use Hryvinskyi\CustomerSignInPasskey\Model\PasskeyNotices;
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use Magento\Framework\UrlInterface;

/**
 * The `x-magento-init` JSON that starts a passkey widget on its root, for the view models of the passkey templates
 *
 * The config holds the widget's two endpoints and the sentences it shows for what the endpoints do not tell, nothing
 * of the visitor and no form key: the sign-in page that prints it is stored by the full-page cache, and the widget
 * reads the form key when it posts. Tags in the JSON are hex-escaped, so a value cannot end the script element.
 */
class WidgetInit
{
    /**
     * @param UrlInterface $urls
     * @param JsonHexTag $json
     * @param PasskeyNotices $notices
     */
    public function __construct(
        private readonly UrlInterface $urls,
        private readonly JsonHexTag $json,
        private readonly PasskeyNotices $notices
    ) {
    }

    /**
     * Get the JSON that starts a widget on the element the selector finds
     *
     * @param string $selector
     * @param string $component The widget's module id
     * @param string $optionsRoute The endpoint that answers the options of the browser's ceremony
     * @param string $stepRoute The endpoint the browser's credential is posted to
     * @param array<string,string> $extra More config of the widget
     * @return string
     */
    public function json(
        string $selector,
        string $component,
        string $optionsRoute,
        string $stepRoute,
        array $extra = []
    ): string {
        return (string)$this->json->serialize([
            $selector => [
                $component => [
                    'optionsUrl' => $this->urls->getUrl($optionsRoute),
                    'stepUrl' => $this->urls->getUrl($stepRoute),
                    'wording' => [
                        'failed' => (string)$this->notices->notUsable(),
                        'unsupported' => (string)$this->notices->browserUnsupported(),
                        'alreadyRegistered' => (string)$this->notices->alreadyRegistered(),
                    ],
                ] + $extra,
            ],
        ]);
    }
}
