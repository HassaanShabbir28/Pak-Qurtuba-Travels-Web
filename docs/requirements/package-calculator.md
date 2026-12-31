# Pak Qurtuba Travels — Ramadan Packages 2027, Promotional Popup, Smart Package Calculator & ACF Theme Options

Act as a senior WordPress developer, ACF expert, full-stack engineer, UI/UX designer, and QA engineer working on our existing Pak Qurtuba Travels Pvt Ltd website.

I have attached four official promotional images provided by the company. The existing website package pages do not currently contain all the updated information from these images.

Your task is to thoroughly analyze these images, update the website packages, implement a homepage promotional popup, and build a complete self-service package estimate calculator with a dedicated, user-friendly ACF management interface.

The primary business objective is to allow customers to independently understand package details and calculate their estimated travel expenses without repeatedly calling our office for basic pricing inquiries.

Complete the actual implementation, not just a proposal or mockup.

---

## 1. Audit the Existing Website

Before starting development:

- Thoroughly inspect the existing WordPress website, custom theme, ACF configuration, Theme Options, package pages, navigation, database, reusable components, and deployment workflow.
- Understand how existing packages and their content are managed.
- Preserve the current website branding, design language, colors, typography, and functionality.
- Reuse existing components and architecture wherever appropriate.
- Do not unnecessarily rebuild existing pages or introduce paid plugins or external APIs.
- Do not break existing functionality, forms, integrations, SEO metadata, or URLs.
- Create backups before making significant modifications.
- Perform all initial development on staging.

---

## 2. Thoroughly Analyze All Four Attached Images

Independently inspect every attached image, including all readable English and Urdu text.

Extract and compare:

- Package names
- Package categories
- Prices
- Room categories
- Makkah hotels
- Madinah hotels
- Hotel distances
- Shuttle services
- Flight dates
- Airline
- Departure and return routes
- Package inclusions
- Package exclusions
- Terms and conditions
- Any other relevant information

### Duplicate Image & Package Handling

Do not treat each promotional image as a separate package.

The first image appears to be a combined Ramadan Umrah Packages 2027 poster containing four packages. The other three images appear to be individual promotional posters for Value, Gold, and Diamond packages.

However, independently verify this yourself.

- If two images contain the same prices and package information but have different graphical designs, treat them as duplicates for promotional purposes.
- If an image contains genuinely different pricing or package information, retain the unique information.
- Do not create duplicate package records.
- Do not discard useful unique information simply because the package name is the same.
- Report conflicting information instead of silently choosing or inventing a value.

### Preliminary Extracted Package Pricing

Independently verify the following information against the original images.

| Package | Sharing | Quad | Triple | Double |
|---|---:|---:|---:|---:|
| Value | 305,000 | 320,000 | 340,000 | 385,000 |
| Gold | 335,000 | 370,000 | 395,000 | 480,000 |
| Diamond | 405,000 | 440,000 | 500,000 | 635,000 |
| Platinum | 340,000 | 480,000 | 565,000 | 725,000 |

Currency: PKR.

Confirm whether all advertised prices are per passenger before implementing the final calculation rules.

### Hotel Information

**Value Package**

- Makkah: Hibah Hijra - 6
- Madinah: Jood Al Marjan
- Shuttle service indicated for both hotels

**Gold Package**

- Makkah: Shaza Wassam 3/4
- Madinah: Ajial - 2
- Combined poster indicates 700 meters and 650 meters respectively.
- Individual poster mentions shuttle service.
- Verify both sources and flag any conflicting information.

**Diamond Package**

- Makkah: Badar Al Massa — 600 meters
- Madinah: Rua Al Khair — 300 meters

**Platinum Package**

- Makkah: Areej Al Wafa — 300 meters
- Madinah: Rua Luxury — 50 meters

### Flight Information

- Airline: Saudia
- Departure: Lahore to Jeddah — 22 February 2027
- Return: Jeddah to Lahore — 14 March 2027

### Advertised Package Inclusions

- Flight ticket
- Visa
- Hotel accommodation
- Bus transportation

Verify which inclusions apply to each package.

### Important Verification Requirements

- The Platinum Sharing price appears to be PKR 340,000, which is lower than the Diamond Sharing price. Verify it rather than automatically correcting it.
- Verify the Gold package hotel distances and shuttle services.
- Use actual room-category labels rather than relying on potentially incorrect passenger icons in the posters.
- Carefully extract the Urdu terms and conditions.
- Do not invent child prices, infant prices, discounts, additional charges, meals, baggage allowances, hotel ratings, or availability information.

For anything that cannot be verified, flag it for confirmation and make the relevant information configurable through ACF.

---

## 3. Homepage Promotional Popup

Create a professional promotional popup for the Ramadan Umrah Packages 2027 campaign.

### Required Functionality

- Automatically display the popup five seconds after the homepage loads.
- Display it only on the homepage.
- Show it once per browsing session by default.
- Do not repeatedly show it on every page navigation.
- Provide a prominent and accessible close button.
- Allow closing through the Escape key.
- Prevent background scrolling while the popup is open.
- Restore the original page scroll position after closing.

### Promotional Image Selection

- If the combined poster contains all four packages and the other posters have duplicate pricing, prioritize the combined poster for the homepage popup.
- If there are genuinely unique promotional images containing different offers, use all necessary unique images inside a responsive carousel.
- Do not display multiple redundant images simply because their designs differ.
- Individual package-specific posters may still be used on their respective package detail pages.

### Popup Design & Responsiveness

The popup must:

- Always appear exactly in the center of the visible screen, horizontally and vertically.
- Remain centered regardless of the current homepage scroll position.
- Use a properly implemented fixed-position overlay.
- Fit completely inside the available viewport.
- Display the entire image, close button, and CTA buttons without requiring the visitor to scroll inside or outside the popup.
- Never require the user to zoom in or zoom out to see the popup.
- Never crop, stretch, or distort promotional images.
- Adapt correctly to desktop, laptop, tablet, mobile, and landscape screens.
- Preserve image readability as much as the screen size permits.

Do not use a fixed desktop-only width or height that causes mobile overflow.

### Popup CTA Buttons

Include:

- View Ramadan Packages
- Calculate Package Estimate

Both buttons must be functional and redirect to their relevant destinations.

### Popup ACF Settings

Make the entire popup manageable through the existing Theme Options.

Include:

- Enable/disable popup
- Promotional image selection
- Multiple promotional images, if supported
- Popup delay in seconds
- Campaign start date
- Campaign expiry date
- Popup frequency
- CTA button labels
- CTA destination links

The default delay must be five seconds.

---

## 4. Update Existing Package Pages

Update all relevant existing packages listing and detail pages according to the verified information extracted from the attached images.

Do not remove unrelated existing packages.

Clearly distinguish Ramadan 2027 packages from regular Umrah or Hajj packages.

### Ramadan Packages

Create or update exactly the verified unique package records:

1. Ramadan 2027 — Value
2. Ramadan 2027 — Gold
3. Ramadan 2027 — Diamond
4. Ramadan 2027 — Platinum

Each relevant package page must contain:

- Package name
- Starting price
- Official promotional image
- Complete room-wise pricing table
- Makkah hotel information
- Madinah hotel information
- Confirmed hotel distances
- Confirmed shuttle services
- Airline information
- Departure and return dates
- Package inclusions
- Verified exclusions
- Terms and conditions
- Availability information, if confirmed
- Frequently asked questions
- Package calculator CTA
- Booking or confirmation CTA

Use the individual promotional images on their corresponding Value, Gold, and Diamond package pages where appropriate.

For Platinum, use the available combined promotional image or a consistent website-native presentation. Do not fabricate a new official advertisement.

### Package Comparison Section

Create a responsive comparison section where customers can compare:

- Package categories
- Sharing prices
- Quad prices
- Triple prices
- Double prices
- Makkah hotels
- Madinah hotels
- Confirmed hotel distances
- Shuttle services

Important package information must be available as actual website text, not only embedded inside promotional images.

---

## 5. Create a Dedicated Package Estimate Calculator Page

Create a new page:

- Navigation label: Package Calculator
- Page heading: Calculate Your Umrah Package Estimate
- Suggested URL: `/package-calculator/`

The calculator must be a fully functional, interactive self-service pricing tool.

Customers must be able to calculate their estimated package cost without:

- Calling the office
- Entering their phone number
- Providing an email address
- Creating an account
- Submitting a contact form

The calculator should answer common pricing questions directly and provide transparent cost breakdowns.

### Step 1 — Select a Package

Allow customers to choose from all active packages that have calculator pricing enabled.

Initially include the four verified Ramadan 2027 packages.

After package selection, automatically display:

- Selected package name
- Package image
- Applicable room prices
- Makkah and Madinah hotels
- Airline
- Travel dates
- Package inclusions

Do not hardcode the calculator to Ramadan 2027 only. Future Umrah and Hajj packages must be manageable through ACF without additional development.

### Step 2 — Select Passenger Quantities

Provide intuitive plus/minus controls for:

- Adults
- Children
- Infants

Display the total number of passengers dynamically.

Allow customers to add and remove passengers easily.

Do not ask for passenger names, CNIC numbers, passport numbers, or other sensitive personal information just to generate a pricing estimate.

### Children and Infant Pricing

Support the following configurable categories:

- Adult
- Child with bed
- Child without bed
- Infant

Use only confirmed company pricing and eligibility rules.

- Never assume that infants or children travel for free.
- Never automatically apply invented discounts.
- Never assume adult prices apply to children.
- If required pricing is missing, display “Price confirmation required.”
- Show a partial estimate for passengers with confirmed prices, clearly identifying which passenger prices are excluded.
- Do not present a partial estimate as a complete final amount.

Allow these categories to be enabled or disabled from Theme Options.

### Step 3 — Select Room Categories

Support:

- Sharing
- Quad
- Triple
- Double

Display the current applicable prices dynamically for the selected package.

Clearly explain each room category according to the company's confirmed accommodation policies.

### Step 4 — Same or Mixed Accommodation

Support two calculation modes.

**Mode A: Same Accommodation Category**

All applicable passengers are assigned to one selected room category.

**Mode B: Mixed Accommodation Categories**

Allow different groups of passengers to select different room categories within the same package.

For example, a family of six may select:

- Two passengers in Double accommodation
- Four passengers in Quad accommodation

The calculator should calculate both groups separately and combine their subtotals.

Provide an intuitive interface to add, edit, and remove passenger groups.

### Room Occupancy Validation

- Correctly distinguish passenger quantities from room quantities.
- Prevent double-counting passengers.
- Ensure all passengers are assigned appropriately.
- Validate Double, Triple, and Quad room occupancy according to confirmed company policies.
- Support multiple rooms of the same category.
- Do not invent single-room supplements.
- Do not automatically charge a passenger for an entire room unless an officially configured rule requires it.
- If a requested room is partially occupied and pricing cannot be determined, indicate that confirmation is required.

Do not allow unsupported room arrangements to appear as confirmed bookings.

### Step 5 — Real-Time Calculation

For confirmed per-person pricing, the calculation logic should be:

Group subtotal = Number of applicable passengers × Applicable per-passenger rate.

Total estimated package cost = Sum of all group subtotals + Approved additional charges, if applicable.

Update all prices instantly whenever a customer:

- Changes the selected package
- Adds a passenger
- Removes a passenger
- Changes a passenger category
- Changes a room category
- Changes accommodation allocation
- Selects an available paid option

The calculator must not require a full page reload after every change.

### Step 6 — Detailed Estimate Summary

Display a professional and clearly understandable summary:

- Selected package
- Travel dates
- Total passengers
- Adult count
- Child count
- Infant count
- Selected accommodation categories
- Applicable rate per passenger
- Group-wise subtotals
- Approved additional charges, if any
- Total estimated package cost
- Average cost per passenger, where meaningful
- Makkah and Madinah hotels
- Package inclusions
- Pending confirmations, if applicable

Use proper PKR currency formatting.

Example: **PKR 1,500,000**

Provide a clear disclaimer:

“This estimate is based on the currently published package rates. Final prices, room allocations, flights, and availability are subject to confirmation at the time of booking.”

Never present an estimated quotation as a guaranteed or confirmed reservation.

### Step 7 — Save, Download and Share Estimate

Provide the following actions:

- Download or print estimate as PDF
- Copy estimate summary
- Share estimate via WhatsApp
- Reset calculator
- Request booking confirmation

The printable or downloadable estimate must include:

- Pak Qurtuba Travels branding
- Estimate date
- Selected package
- Travel dates
- Passenger details by category
- Accommodation details
- Complete pricing breakdown
- Estimated total
- Official company contact details
- Estimate disclaimer

Use the existing verified company WhatsApp number.

The WhatsApp action should open a prefilled message containing the selected package, passenger quantities, accommodation categories, total estimate, and any pending pricing confirmations.

Do not automatically send a WhatsApp message or make contact submission mandatory.

---

## 6. Calculator CTAs Throughout the Website

The calculator must be accessible from multiple relevant areas.

### Main Navigation Bar

- Add a new “Package Calculator” navigation item.
- Include it in both desktop and mobile navigation.
- Make it visually prominent while maintaining the existing header design.
- Ensure all navigation items remain responsive.

### Homepage

Create a dedicated, professionally designed homepage section.

Suggested heading:

**Estimate Your Umrah Package Cost**

Suggested description:

“Select your preferred package, add your passengers, and calculate your estimated travel cost instantly.”

CTA:

**Calculate My Package**

Place this section naturally near existing package listings or another relevant area.

### Packages Listing Page

Add a prominent calculator CTA near the packages listing or package comparison section.

Add a “Calculate Estimate” button to relevant individual package cards.

### Every Relevant Package Detail Page

Create a dedicated calculator CTA section on every applicable package detail page.

When a customer clicks the CTA, automatically open the calculator with that specific package already selected.

Use stable package identifiers and validate them against active package records.

### Homepage Promotional Popup

Include a functional “Calculate Package Estimate” CTA inside the promotional popup.

### Footer

Add a Package Calculator link to the relevant footer navigation section if suitable.

All CTA text and relevant content should be manageable through ACF wherever appropriate.

---

## 7. Dedicated ACF Field Group & Theme Options Architecture

This is one of the most important requirements.

I want complete control over the calculator through the WordPress admin panel without having to edit code.

Create a completely separate ACF field group named:

**Package Calculator Settings**

Integrate this field group into the website's existing Theme Options.

Do not scatter calculator configuration across unrelated ACF field groups, individual WordPress pages, or random settings screens.

### Required Theme Options Structure

Create one main tab named:

**Package Calculator**

Inside this main tab, create organized individual inner tabs or secondary navigation.

The structure should be similar to:

- Theme Options
  - Existing website settings
  - Package Calculator
    - General Settings
    - Package Management
    - Room Categories & Pricing
    - Children & Infant Pricing
    - Additional Charges
    - Calculator Content
    - Estimate & PDF Settings
    - WhatsApp & Booking Settings
    - CTA Settings
    - Terms & Conditions
  - Ramadan Promotional Popup
  - Other existing settings

All calculator-related settings must remain inside the single main Package Calculator tab.

Do not create ten unrelated main-level Theme Options tabs.

If the installed ACF version does not support nested tabs natively, implement a clean secondary tab interface or an appropriate grouped alternative using the existing theme architecture.

The visual result must remain organized, intuitive, and easy to understand.

### A. General Settings

Include fields for:

- Enable or disable calculator
- Calculator page selection
- Calculator page title
- Calculator description
- Default package selection
- Currency label
- Enable same-category mode
- Enable mixed-category mode
- Passenger quantity limits
- Enable or disable relevant calculator features

### B. Package Management

Provide an intuitive package-management interface.

Administrators should be able to:

- Select an existing package.
- Enable or disable calculator availability.
- Manage package title and season.
- Manage package promotional images.
- Manage active, inactive, or expired status.
- Manage package validity dates.
- Manage hotel details.
- Manage airline and travel information.
- Manage package inclusions and exclusions.

Integrate with the existing package records rather than building an unnecessary duplicate list of packages.

### C. Room Categories & Pricing

For each selected package, provide clearly labeled editable fields:

- Sharing price per passenger
- Quad price per passenger
- Triple price per passenger
- Double price per passenger
- Category-specific confirmed occupancy rules
- Availability of each accommodation category

Use appropriate numeric fields and clearly display the PKR currency label.

Make it visually obvious which package is currently being edited.

Administrators must not accidentally update Gold prices while intending to update Diamond prices.

### D. Children & Infant Pricing

Provide package-specific configurable fields for:

- Child with bed price
- Child without bed price
- Infant price
- Applicable age ranges or eligibility rules
- Enable/disable each passenger category

Support confirmed category-specific pricing where necessary.

Clearly differentiate:

- A confirmed zero price
- A missing or unconfirmed price
- A disabled pricing category

Do not automatically interpret empty fields as zero.

### E. Additional Charges

Support configurable, officially approved additional charges.

Include suitable fields for:

- Charge name
- Description
- Amount
- Applicable package
- Applicable passenger category
- Per-passenger or fixed charge
- Mandatory or optional status
- Enabled or disabled status

Do not automatically introduce any new charges.

### F. Calculator Content

Make customer-facing calculator text editable, including:

- Page heading
- Introductory description
- Package selection heading
- Passenger selection instructions
- Room-category explanations
- Estimate summary heading
- Empty-state messages
- Missing-price messages
- FAQ content

### G. Estimate & PDF Settings

Include:

- Enable/disable PDF or print functionality
- Company logo
- Estimate document title
- Estimate disclaimer
- Company contact details
- Estimate footer text
- Estimate validity information, if officially confirmed

### H. WhatsApp & Booking Settings

Include:

- WhatsApp number
- WhatsApp button label
- Prefilled WhatsApp message template
- Booking confirmation CTA label
- Booking confirmation destination
- Enable/disable WhatsApp sharing

Use placeholders such as package name, passenger count, accommodation categories, and estimated total where appropriate.

### I. CTA Settings

Provide clearly organized controls for:

- Navigation CTA label
- Homepage calculator section heading
- Homepage calculator section description
- Homepage CTA label
- Package page CTA heading
- Package page CTA description
- Package page CTA label
- Promotional popup calculator CTA label

Allow relevant CTA sections to be enabled or disabled individually.

### J. Terms & Conditions

Include:

- General calculator disclaimer
- Pricing disclaimer
- Booking confirmation notice
- Availability notice
- Package-specific terms where appropriate

Ensure important disclaimers appear consistently on the website, calculator, and printable estimates.

---

## 8. ACF Admin Experience for Non-Technical Staff

The WordPress admin interface must be extremely easy to understand.

A non-technical office employee should be able to update package prices and settings without developer assistance.

### Required UX Standards

- Use simple, descriptive field labels.
- Organize related fields into logical tabs and groups.
- Add concise instructions and practical examples below fields.
- Display prices with PKR labels.
- Use appropriate input types, including date pickers, dropdowns, number fields, toggles, image uploaders, and conditional fields.
- Use conditional logic to hide irrelevant options.
- Provide sensible safe defaults.
- Add validation messages for missing or incorrect data.
- Avoid exposing field keys, JSON, PHP, technical configuration names, or raw code.
- Avoid unnecessarily complicated repeaters or deeply nested field structures.
- Make package names and pricing sections clearly distinguishable.
- Keep the interface uncluttered.
- Prevent invalid, negative, or incorrectly formatted prices.
- Provide clear confirmation when settings have been saved.

Design the interface from the perspective of an office employee who has no technical background.

### Example Admin Workflow

An administrator should be able to:

1. Open WordPress Admin.
2. Go to Theme Options.
3. Select Package Calculator.
4. Open Room Categories & Pricing.
5. Select Ramadan 2027 — Gold.
6. Change the Double price.
7. Save the settings.

The new price must automatically appear everywhere relevant.

No coding, database editing, or manual changes to multiple pages should be required.

---

## 9. Centralized Package Data — Single Source of Truth

Never hardcode independent pricing tables into multiple templates or components.

Maintain one authoritative data source for package prices and other shared information.

All the following must retrieve their data from the same centrally managed package records:

- Packages listing page
- Individual package pages
- Package comparison section
- Homepage package cards
- Calculator
- PDF estimates
- WhatsApp estimate summaries

When an administrator updates an approved price from the dedicated Theme Options interface, the updated price must automatically reflect across the entire website.

If package data already exists in custom post types or an existing ACF structure, extend and reuse that structure. The dedicated Theme Options calculator interface should manage the authoritative data rather than creating conflicting duplicate prices.

Handle existing promotional images carefully. If a package price is changed and its official promotional poster displays outdated pricing, flag the poster for replacement. Do not allow outdated poster prices to mislead customers.

Do not require paid ACF upgrades or additional plugins unless genuinely necessary. If an existing limitation prevents functionality, explain it before introducing a new dependency.

---

## 10. UI/UX and Website Design Requirements

Preserve the website's existing branding and design language.

The calculator should feel like a professional travel booking tool rather than a basic enquiry form.

Use:

- Clean package selection cards
- Professional room-category selectors
- Simple passenger counters
- Dynamic pricing summaries
- Clear visual hierarchy
- Readable typography
- Proper spacing
- Accessible tooltips where helpful
- Professional CTA buttons
- Responsive layouts

Desktop layout may use two columns, with calculator controls on one side and a sticky estimate summary on the other.

Mobile layout must use a clean, responsive single-column structure with a clearly accessible estimated total.

Avoid:

- Excessive animation
- Unnecessary decorative content
- Complicated forms
- Broken responsive layouts
- Horizontal scrolling
- Cluttered navigation
- Low-contrast text
- Overly technical terminology

The experience must be particularly easy for non-technical and elderly visitors.

---

## 11. FAQs to Reduce Repetitive Customer Calls

Add relevant and verified frequently asked questions to the calculator and package pages.

Cover:

- Is the displayed rate per person?
- What is Sharing accommodation?
- What is Quad accommodation?
- What is Triple accommodation?
- What is Double accommodation?
- Can family members select different room categories?
- How are children and infants charged?
- What is included in the package?
- Is the visa included?
- Are flights included?
- Is transportation included?
- Which hotels are included?
- What are the hotel distances?
- Is shuttle service available?
- Are the displayed prices final?
- How can I confirm my booking?
- What happens if availability or prices change?

Only use verified company policies and approved package information.

The customer should be able to answer most basic package-related questions without contacting the office.

---

## 12. Technical Quality, Security and Performance

- Follow the existing theme coding standards.
- Ensure all frontend and backend inputs are sanitized and validated.
- Validate package IDs and passenger quantities.
- Reject negative, decimal, invalid, and unreasonable passenger quantities.
- Prevent duplicate passenger calculations.
- Handle missing pricing safely.
- Prevent inactive or expired packages from being selectable.
- Never trust user-modifiable frontend prices for server-generated estimates.
- Avoid collecting sensitive personal information.
- Optimize promotional images and scripts.
- Preserve website performance and SEO.
- Prevent console errors, broken links, layout shifts, and mobile overflow.
- Preserve existing header, footer, forms, and integrations.
- Add appropriate SEO metadata for the new calculator page.
- Prevent staging pages from being indexed by search engines.

Do not add unnecessary external services or paid dependencies.

---

## 13. Thorough Testing & Acceptance Criteria

Test the implementation comprehensively before presenting it for approval.

Assuming confirmed per-passenger pricing, verify these examples:

| Scenario | Expected Total |
|---|---:|
| Value — 1 Sharing passenger | PKR 305,000 |
| Gold — 2 Double passengers | PKR 960,000 |
| Diamond — 3 Triple passengers | PKR 1,500,000 |
| Platinum — 4 Quad passengers | PKR 1,920,000 |
| Value — 2 Double + 4 Quad passengers | PKR 2,050,000 |

Also test:

- Adding and removing passengers
- Switching between packages
- Changing accommodation categories
- Mixed accommodation groups
- Multiple rooms
- Missing child and infant rates
- Valid zero-price configurations
- Invalid inputs
- Inactive and expired packages
- Direct calculator links with preselected packages
- Real-time calculation accuracy
- PDF and print estimate accuracy
- WhatsApp summary accuracy
- Calculator reset functionality
- All CTA links
- Homepage popup timing
- Popup viewport centering
- Popup close functionality
- Mobile, tablet, and desktop responsiveness
- ACF field validation
- Theme Options tab organization
- Centralized package price updates
- Existing website functionality

### Mandatory ACF Demonstration

On staging, demonstrate the following:

1. Open the dedicated Package Calculator tab in Theme Options.
2. Select a package.
3. Change one of its prices.
4. Save the changes.
5. Verify that the updated price appears on the package page, package comparison section, calculator, and generated estimate.
6. Restore the original verified price.

This demonstration must prove that a non-technical administrator can independently manage the entire calculator.

---

## 14. Deployment Workflow — Staging First, Then Live

Do not make direct changes to the live website.

### Phase 1 — Staging

- Audit the existing project.
- Create backups.
- Analyze all four attached images.
- Identify unique packages and conflicting data.
- Update the existing package pages.
- Implement the homepage promotional popup.
- Create the dedicated calculator page.
- Add calculator CTAs throughout the website.
- Create and organize the dedicated ACF Theme Options interface.
- Complete all functionality and responsive testing.
- Fix identified issues.
- Verify central pricing synchronization.
- Provide staging URLs and screenshots.
- Provide a summary of completed functionality.
- Provide testing results.
- Report any remaining data discrepancies or unconfirmed package rules.

Wait for my review and approval before production deployment.

### Phase 2 — Live Deployment

After staging approval and resolution of outstanding business-critical pricing issues:

- Create a fresh production backup.
- Deploy the approved implementation to the live website.
- Verify all updated package pages.
- Verify popup functionality.
- Verify calculator functionality and pricing.
- Verify all navigation and CTA links.
- Verify WordPress Theme Options and ACF fields.
- Clear relevant caches.
- Test the complete production website.
- Maintain a rollback plan.
- Provide final live URLs and deployment confirmation.

---

## 15. Final Deliverables

The completed implementation must include:

- Verified and deduplicated Ramadan 2027 packages
- Updated package listing and detail pages
- Package comparison section
- Responsive homepage promotional popup with a five-second delay
- Dedicated functional package estimate calculator
- Real-time passenger and accommodation calculations
- Adult, child, and infant pricing support
- Mixed accommodation support
- Transparent estimate breakdown
- PDF/print and WhatsApp sharing functionality
- Calculator navigation link
- Dedicated homepage calculator section
- Calculator CTAs on individual package pages
- Calculator CTA inside the promotional popup
- Dedicated ACF Package Calculator field group
- A single main Calculator tab with organized inner tabs in Theme Options
- User-friendly package and pricing administration
- Centralized package data management
- Relevant FAQs
- Fully tested staging implementation
- Approved production deployment

## Final Instructions

Do not simply explain how these features could be implemented. Perform the actual implementation using the existing project environment and available tools.

Make sensible technical decisions independently and preserve the existing website architecture wherever practical.

Never invent business-critical prices, policies, travel details, or accommodation rules. Flag unconfirmed information while continuing with all other development that can safely be completed.

The final system must be professional, accurate, responsive, easy to maintain, and simple enough that a non-technical employee can manage packages and calculator settings directly through WordPress Theme Options.

Most importantly, the customer must be able to calculate and understand their estimated package cost independently without repeatedly contacting our office.

Complete staging first, obtain approval, and then deploy to production.