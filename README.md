# Alt Akismet

> Akismet Integration for Statamic!

**Compatibility:** This addon supports Statamic 6.x (PHP 8.3+, Laravel 12+). For older Statamic versions use a previous release.

## Features

This addon lets you integrate Akismet into your Statamic forms. We've tried to put some guesswork into working out which fields are which to try and minimise the amount of config required on forms.

Mark your entries as spam or ham - notifications etc won't come through if marked as spam.

## How to Install

You can search for this addon in the `Tools > Addons` section of the Statamic control panel and click **install**, or run the following command from your project root:

``` bash
composer require alt-design/alt-akismet
```

## How to Use

Once you've got this puppy installed, add `ALT_AKISMET_API_KEY` to your `.env` file, pop your key in, off you go!

The key is read through `config('alt-akismet.api_key')`, so it keeps working when your config is cached (`php artisan config:cache`). If you'd rather set it somewhere other than `.env`, publish the config file:

``` bash
php artisan vendor:publish --tag=alt-akismet-config
```

## Where submissions are kept

### Statamic 6.44 and later

Statamic keeps spam submissions itself from 6.44, so the addon no longer keeps anything of its own. It asks Akismet about each submission and, when the answer is spam, marks the submission as spam and leaves the rest to Statamic:

- Spam is stored with the form's other submissions, wherever your site keeps them (files, or the database with `statamic/eloquent-driver`). Nothing is written to `content/alt-akismet`, so the addon works on a read-only filesystem.
- Spam is hidden from the form's normal submissions list, sends no emails, and is deleted by Statamic after 30 days (`delete_spam_submissions_after` in `config/statamic/forms.php`).
- A form that doesn't store submissions doesn't keep its spam either.
- The **Alt Akismet** page in the control panel lists every submission Akismet has checked. **Report Ham** on a caught submission turns it into a normal submission and sends the form's emails, as if it had never been caught. **Report Spam** moves a submission out of the normal list. These do the same as Statamic's own **Mark as Not Spam** and **Mark as Spam** actions and need the same permission (**Manage form spam**).

**Upgrading a site:** there is nothing to run. Submissions already let through are in Statamic and stay listed. The copies in `content/alt-akismet` from before the upgrade are no longer read: spam caught before the upgrade is not carried over, and once you no longer need it you can delete that folder.

### Statamic 6.0 to 6.43

Nothing changes: the addon keeps a copy of each checked submission in `content/alt-akismet`, as it always has.

## Questions etc

Drop us a big shout-out if you have any questions, comments, or concerns. We're always looking to improve our addons, so if you have any feature requests, we'd love to hear them.

### Starter Kits
- [Alt Starter Kit](https://statamic.com/starter-kits/alt-design/alt-starter-kit) 

### Addons
- [Alt Cookies Addon](https://github.com/alt-design/Alt-Cookies-Addon)
- [Alt SEO Addon](https://github.com/alt-design/Alt-SEO-Addon)
- [Alt Redirect Addon](https://github.com/alt-design/Alt-Redirect-Addon)
- [Alt Inbound Addon](https://github.com/alt-design/Alt-Inbound-Addon)
- [Alt Sitemap Addon](https://github.com/alt-design/Alt-Sitemap-Addon)
- [Alt Password Protect Addon](https://github.com/alt-design/Alt-Password-Protect-Addon)
- [Alt Google 2FA Addon](https://github.com/alt-design/Alt-Google-2fa-Addon)

## Postcardware

Send us a postcard from your hometown if you like this addon. We love getting mail from other cool peeps!

Alt Design  
St Helens House  
Derby  
DE1 3EE  
UK  

