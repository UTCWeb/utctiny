# utctiny

URL Shortener with [YOURLS](https://yourls.org).

Composer installs Sean’s QR Code plugin from its GitHub release. The install and update hooks apply the UTC Power C from `user/plugins/utc-qr-logo-toggle/logo.png`. Run `composer install` to fetch the plugin and apply the logo.

### Contributing

- Fork it (https://github.com/UTCWeb/utctiny/fork)
- Clone it (git clone https://github.com/youruser/utctiny)
- `ddev restart`
- `cp user/config-sample.php user/config.php`
- Edit config.php to change $yourls_user_passwords `'admin' => 'phpass:yourls"`
- https://utctiny.ddev.site/admin/
- Install and set Plugins like prod, but don't enable SAML plugins
- Create your feature branch (git checkout -b feature/UTCT-1-your-branch-name)
- Commit your changes (git commit -m 'UTCT-1-Description of a commit')
- Push to the branch (git push origin feature/UTCT-1-your-branch-name)
- Create a new Pull Request

### Collaborators

- [UTCGilligan](https://github.com/UTCGilligan)
- [MajorS](https://github.com/majorschwartz)
- [DanielD](https://github.com/danielduggin2)
