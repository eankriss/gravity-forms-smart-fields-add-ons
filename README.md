# Gravity Forms Smart Fields

Version 1.2.1 is a separate add-on for Gravity Forms. It does not replace or modify the Gravity Forms plugin.

## Fields

### Smart Phone

- United States is the default country.
- Configure either **All countries — show dropdown** or **One country only — hide dropdown**.
- Blocks letters and manually typed special characters. Formatting characters are inserted automatically.
- Stores a normalized international value such as `+12015550123`.
- Dynamically initializes when a Gravity Form is inserted through an Elementor or other JavaScript popup.

### Date of Birth

- Uses `MM/DD/YYYY`.
- Blocks letters and manually typed special characters.
- Includes day, month, and 12-year calendar views.
- Opens on the current date/month when the field is empty.
- Previous/next, month, and year controls remain open while navigating.
- Does not display an automatically calculated age.
- Disallows future dates and dates more than 125 years ago.
- The calendar is attached to the document while open so it is not clipped or hidden by popup containers.

### Smart Consent

- Checked and required by default.
- Uses Gravity Forms-compatible consent/checkbox classes so site CSS can style it like a normal consent field.

## Optional icons

Each Smart Field has a **Show a decorative icon on the left** setting in the Gravity Forms form editor.

## Popup compatibility

The frontend runtime is loaded on public pages because popup builders may inject the form only after the page has loaded. It initializes through:

- Gravity Forms render events
- Elementor popup show events
- A DOM mutation observer for other popup/modal builders
- Delegated keyboard, paste, input, blur, and click handlers

## Styling

The bundled stylesheet contains only the structural styles needed by the phone selector and DOB calendar. It avoids aggressive field-level `!important` declarations so Elementor, theme CSS, or Shortcodes Custom CSS can control the form appearance.

`VOB-POPUP-CUSTOM-CSS.css` contains the supplied Form 11 popup CSS updated with selectors for:

- `.gfield--type-gfsf_phone`
- `.gfield--type-gfsf_dob`
- `.gfield--type-gfsf_consent`
- `.gfsf-phone-control`
- `.gfsf-dob-control`
- `.gfsf-consent-control`

## Installation or update

1. In WordPress, go to **Plugins → Add New → Upload Plugin**.
2. Upload the ZIP.
3. When WordPress detects the existing version, choose **Replace current with uploaded**.
4. Clear site, optimization, CDN, and browser caches after updating.
