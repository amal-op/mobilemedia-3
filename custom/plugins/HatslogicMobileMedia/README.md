# HatslogicMobileMedia Plugin

## What the Plugin Does

The HatslogicMobileMedia plugin extends Shopware 6.7 to provide mobile-specific media management for products. It allows merchants to assign different media images for mobile devices, enabling a tailored shopping experience for mobile users. This functionality ensures that product media can be optimized for various screen sizes and resolutions, enhancing the visual appeal and usability of mobile storefronts.

## How to Install and Configure

### Installation (Manual Method)

1. **Download the Plugin:**
   Clone or download the HatslogicMobileMedia plugin from the repository.

2. **Place Plugin in Directory:**
   Copy the plugin folder to your Shopware installation:
```
   custom/plugins/HatslogicMobileMedia
```
   Make sure the plugin structure looks like this:
```
   custom/plugins/HatslogicMobileMedia/
   ├── src/
   ├── composer.json
   └── ...
```

3. **Refresh Plugin List:**
   Navigate to your Shopware installation directory and run:
```bash
   bin/console plugin:refresh
```

4. **Install the Plugin:**
   Run the following command to install the plugin:
```bash
   bin/console plugin:install HatslogicMobileMedia
```

5. **Activate the Plugin:**
   Activate the plugin using the command:
```bash
   bin/console plugin:activate HatslogicMobileMedia
```
   
   Or install and activate in one command:
```bash
   bin/console plugin:install --activate HatslogicMobileMedia
```

6. **Clear Cache:**
   Clear the Shopware cache to ensure all changes take effect:
```bash
   bin/console cache:clear
```

7. **Verify Installation:**
   Check if the plugin is installed and activated:
```bash
   bin/console plugin:list
```
   You should see HatslogicMobileMedia listed as "installed" and "active".

### Alternative: Installation via Administration Panel

1. Place the plugin in `custom/plugins/HatslogicMobileMedia` as described above
2. Log in to your Shopware administration panel
3. Navigate to **Extensions → My Extensions**
4. The plugin should appear in the list
5. Click **Install** and then **Activate**
6. Clear cache from the admin panel or via command line

## How Mobile Media Differs from Regular Media

Mobile media refers specifically to the images and media assets that are optimized for mobile devices. Unlike regular media, which may be designed for larger screens, mobile media is tailored to fit smaller displays, ensuring faster loading times and better user experience on mobile devices. The HatslogicMobileMedia plugin allows you to manage these assets separately, providing the flexibility to enhance the mobile shopping experience without affecting the desktop version.

## Usage Examples

### Assigning Mobile Media to Products

1. **Navigate to Product Management:**
   In the Shopware administration panel, go to the product management section.

2. **Select a Product:**
   Choose the product you want to edit.

3. **Upload Mobile Media:**
   In the media section of the product edit page, you will find an option to upload mobile-specific images. Select the images you want to use for mobile devices.

4. **Save the Product:**
   After assigning the mobile media, save the product to apply the changes.

### Viewing Mobile Media on Different Devices

To see the effect of your mobile media assignments:

1. **Open the Storefront:**
   Access your Shopware storefront on a mobile device or use a responsive design tool in your browser.

2. **Navigate to the Product:**
   Find the product you edited and observe how the mobile media is displayed.

3. **Compare with Desktop View:**
   Switch to a desktop view to see the regular media in action, ensuring that both media types are functioning as intended.

### Testing

   The HatslogicMobileMedia plugin includes comprehensive PHPUnit tests to ensure functionality and reliability. Tests are organized into three main categories: Unit tests, Integration tests, and Storefront tests.

1. **Prerequisites**
      Ensure PHPUnit is installed in your Shopware project:
      bashcomposer require --dev phpunit/phpunit

2. **Running Tests**
      ***Run all tests in the plugin:***
      ./vendor/bin/phpunit -c custom/plugins/HatslogicMobileMedia/phpunit.xml
      ***Run only Unit tests:***
      ./vendor/bin/phpunit -c custom/plugins/HatslogicMobileMedia/phpunit.xml custom/plugins/HatslogicMobileMedia/tests/Unit/
      ***Run only Integration tests:***
      ./vendor/bin/phpunit -c custom/plugins/HatslogicMobileMedia/phpunit.xml custom/plugins/HatslogicMobileMedia/tests/Integration/
      
## Conclusion

The HatslogicMobileMedia plugin is a powerful tool for enhancing the mobile shopping experience in Shopware. By allowing separate media management for mobile devices, it helps merchants optimize their storefronts for better engagement and conversion rates. For further assistance, please refer to the documentation or contact support.