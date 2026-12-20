# Laravel SMS Package 📲
A Laravel package for sending SMS using **PayamResan**, **KaveNegar**, and **FarazSMS** drivers.

## Requirements ⚙️
- **PHP**: `>=7.2`
- **Laravel**: `^8.0`, `^9.0`, `^10.0`, `^11.0`, `^12.0`

---

## Installation 🛠️
Install the package via Composer:
```bash
composer require puzzley/sms
```

---

## Configuration ⚙️

1. **Publish the Configuration File**:
   Run the following command to publish the `sms.php` config file:
   ```bash
   php artisan vendor:publish --tag=sms-config
   ```

2. **Add Environment Variables**:
   Update your `.env` file with the necessary credentials:
   ```env
   DEFAULT_SMS_SERVICE=KaveNegar

   PAYAMRESAN_USERNAME=your-username
   PAYAMRESAN_PASSWORD=your-password
   PAYAMRESAN_SERVICE_NUMBER_DEFAULT=XXXX

   KAVENEGAR_API_KEY=your-api-key
   KAVENEGAR_SERVICE_NUMBER_DEFAULT=90004803

   FARAZSMS_API_KEY=your-api-key
   FARAZSMS_LINE_NUMBER=3000505
   FARAZSMS_BASE_URL=https://api.iranpayamak.com
   ```
3. **Set Default Service**:
   The default SMS service can be set in your `.env` file using `DEFAULT_SMS_SERVICE`.

### FarazSMS REST API
FarazSMS uses the official REST API at `https://api.iranpayamak.com`. Authenticate every request with the case-sensitive `Api-Key` header. Create the key in the FarazSMS panel and store it as `FARAZSMS_API_KEY`.

- Simple / bulk SMS: `POST /ws/v1/sms/simple`
- Pattern / OTP SMS: `POST /ws/v1/sms/pattern`
- Official docs: [https://docs.farazsms.com](https://docs.farazsms.com)

`FARAZSMS_LINE_NUMBER` is the sender line (for example `3000505`). `FARAZSMS_SERVICE_NUMBER_DEFAULT` is still accepted as the sender key. Override the API host with `FARAZSMS_BASE_URL` when needed.

---

## Usage 🚀

The package provides a unified interface for interacting with different SMS services:

```php
use SMS;

// Sending an SMS
$smsId = SMS::send('09123456789', 'Your message here');

// Using a specific driver
$smsId = SMS::driver('FarazSMS')->send('09123456789', 'Your message here');

// Pattern / OTP SMS (template is the FarazSMS pattern code)
SMS::driver('Farazsms')->lookup('09123456789', 'pattern_code', '12345');

// Check Status
$status = SMS::driver('PayamResan')->status($smsId);

// Send Verification Code
SMS::driver('KaveNegar')->sendVerifyCode('09123456789', 'Verification message');
```

---

## Credits 👏
- **Mohammad Zare Moghadam**
- **Amir Reza Rezaei**

---

## License 📜
This package is open-sourced software licensed under the [MIT License](LICENSE).
