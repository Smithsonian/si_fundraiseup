<?php

namespace Drupal\si_fundraiseup;

/**
 * Builds the Content Security Policy sources required by Fundraise Up.
 *
 * The Fundraise Up snippet is only a loader: once it runs it pulls in the
 * widget from Fundraise Up's CDN, which in turn loads the payment processors'
 * SDKs and talks to their APIs. None of those hosts are visible to the
 * Content Security Policy module's library scanner, so they have to be
 * declared explicitly.
 *
 * The source lists below mirror Fundraise Up's published requirements at
 * https://fundraiseup.com/support/content-security-policy/ and are grouped so
 * that sources only needed for an optional payment method can be left out of
 * the policy when that method is not in use.
 *
 * @see si_fundraiseup_page_attachments()
 */
final class FundraiseUpCsp {

  /**
   * Sources needed by every Fundraise Up account.
   *
   * Script hosts are added to both 'script-src' and 'script-src-elem' to match
   * the convention used by the CSP module's own library scanner, so that the
   * sources apply whether or not a site has enabled the more specific
   * directive.
   *
   * @var array<string, string[]>
   */
  private const SOURCES_REQUIRED = [
    // The loader snippet fetches the widget from cdn.fundraiseup.com, and the
    // widget loads Stripe.js for card processing. m.stripe.network is Stripe's
    // fraud-detection script.
    'script-src' => ['*.fundraiseup.com', '*.stripe.com', 'm.stripe.network'],
    'script-src-elem' => ['*.fundraiseup.com', '*.stripe.com', 'm.stripe.network'],
    // fndrsp.net and fndrsp-checkout.net are Fundraise Up's API endpoints;
    // the Stripe hosts receive tokenised card details.
    'connect-src' => [
      'fndrsp.net',
      'fndrsp-checkout.net',
      '*.fundraiseup.com',
      '*.stripe.com',
    ],
    // The donation checkout and Stripe's card fields render in iframes.
    'frame-src' => ['*.fundraiseup.com', '*.stripe.com'],
    // ucarecdn.com / *.ucarecd.net serve campaign images uploaded in the
    // Fundraise Up dashboard. data: and blob: are used for inline icons and
    // for images the widget generates at runtime.
    'img-src' => [
      'data:',
      'blob:',
      '*.fundraiseup.com',
      'ucarecdn.com',
      '*.ucarecd.net',
    ],
    'font-src' => ['*.fundraiseup.com', '*.stripe.com'],
    // The widget styles itself with inline <style> elements and style
    // attributes, so Fundraise Up requires 'unsafe-inline' for styles. The CSP
    // module treats the element and attribute sub-directives independently and
    // materialises 'style-src-elem' as soon as any library loads an external
    // stylesheet, so 'unsafe-inline' has to be declared on all three: allowing
    // it on 'style-src' alone would be silently overridden.
    'style-src' => ["'unsafe-inline'"],
    'style-src-elem' => ["'unsafe-inline'"],
    'style-src-attr' => ["'unsafe-inline'"],
  ];

  /**
   * Sources needed when PayPal is enabled as a payment method.
   *
   * @var array<string, string[]>
   */
  private const SOURCES_PAYPAL = [
    'script-src' => ['*.paypal.com', '*.paypalobjects.com'],
    'script-src-elem' => ['*.paypal.com', '*.paypalobjects.com'],
    'connect-src' => ['*.paypal.com', '*.paypalobjects.com'],
    'frame-src' => ['*.paypal.com'],
    'img-src' => ['*.paypalobjects.com'],
  ];

  /**
   * Sources needed when Google Pay is enabled as a payment method.
   *
   * @var array<string, string[]>
   */
  private const SOURCES_GOOGLE_PAY = [
    'script-src' => ['pay.google.com'],
    'script-src-elem' => ['pay.google.com'],
    'connect-src' => ['pay.google.com', 'https://google.com/pay'],
    'frame-src' => ['pay.google.com'],
    'img-src' => ['pay.google.com'],
  ];

  /**
   * Sources needed by the address autocomplete used for UK based accounts.
   *
   * @var array<string, string[]>
   */
  private const SOURCES_ADDRESS_LOOKUP = [
    'connect-src' => ['api.addressy.com'],
  ];

  /**
   * Build the policy sources for the enabled Fundraise Up features.
   *
   * @param array<string, bool> $options
   *   The 'csp' portion of si_fundraiseup.settings: an array of booleans keyed
   *   by 'paypal', 'google_pay' and 'address_lookup'.
   *
   * @return array<string, string[]>
   *   Policy sources keyed by directive name, in the format expected by the
   *   CSP module's '#attached' handling.
   */
  public static function getSources(array $options): array {
    $groups = [self::SOURCES_REQUIRED];
    if (!empty($options['paypal'])) {
      $groups[] = self::SOURCES_PAYPAL;
    }
    if (!empty($options['google_pay'])) {
      $groups[] = self::SOURCES_GOOGLE_PAY;
    }
    if (!empty($options['address_lookup'])) {
      $groups[] = self::SOURCES_ADDRESS_LOOKUP;
    }

    $sources = [];
    foreach ($groups as $group) {
      foreach ($group as $directive => $directiveSources) {
        $sources[$directive] = array_merge($sources[$directive] ?? [], $directiveSources);
      }
    }

    return $sources;
  }

}
