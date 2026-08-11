# si_fundraiseup
Simple Drupal module to add the FundraiseUp javascript to the header.  You just need to enter the fundraise up (fru) subaccount code provided.  The module is compatible with Drupal 8 and above.
## Installation & Implementation Steps
1. Add the following to the repositories array in composer.json
```    
{
    "type": "vcs",
    "url": "git@github.com:Smithsonian/si_fundraiseup.git"
    }
```
2. Run composer require drupal/si_fundraiseup to download the module
3. Enable the module and then add the fru subaccount code from the javascript snippet at /admin/config/services/fundraiseup
4. Change the donation link to the one provided by FundraiseUp.  If you are testing in your dev environment, change the url to the dev url for it to work.

## Content Security Policy

If the [Content Security Policy](https://www.drupal.org/project/csp) module is
installed, this module declares everything the Fundraise Up widget needs. No
Fundraise Up sources need to be entered in the CSP settings form, and nothing
needs to be added to a site's own policy-altering module.

What is declared, and why:

* **The inline snippet.** It is allowed with a `script-src-elem` hash rather
  than a nonce. The snippet is built from configuration only, so the hash is
  stable and survives the page cache; a per-request nonce would be baked into
  the cached HTML and would no longer match the header sent with it. If the
  site's policy already allows `'unsafe-inline'` for scripts, `'unsafe-inline'`
  is kept instead of the hash, because adding a hash would switch the policy to
  hash-only and block every other inline script on the page.
* **The widget's hosts,** taken from
  [Fundraise Up's published CSP requirements](https://fundraiseup.com/support/content-security-policy/)
  and listed with comments in `src/FundraiseUpCsp.php`. The hosts every account
  needs (Fundraise Up, Stripe, and the campaign image CDN) are always added.
  The hosts only needed for PayPal, Google Pay, and the UK address
  autocomplete are added when the matching checkbox is enabled at
  `/admin/config/services/fundraiseup`, so a site does not have to allow
  payment processors it does not use.

Sources are attached to the response carrying the snippet, so they are absent
from the policy on admin pages, where the snippet is not added.

Note that Fundraise Up requires `style-src 'unsafe-inline'`, which this module
declares on `style-src`, `style-src-elem`, and `style-src-attr`. The CSP module
treats those three independently, and it materialises `style-src-elem` on its
own as soon as any library on the page loads an external stylesheet, so
declaring `'unsafe-inline'` on `style-src` alone would be silently overridden.

One thing this module deliberately does not do:

* Payment methods that open a pop-up also need the
  `Cross-Origin-Opener-Policy: same-origin-allow-popups` response header. That
  is not part of the Content Security Policy and has to be set by the web
  server or by a module that manages response headers.