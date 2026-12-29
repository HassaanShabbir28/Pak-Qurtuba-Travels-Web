<?php
/**
 * Eight travel guides (default posts) for SEO. Run with: wp eval-file seed-blogs-2026.php
 * Safe to re-run: posts are matched by slug and updated.
 */
defined('ABSPATH') || exit;

function pqb_img($slug) {
	$a = get_posts(['post_type' => 'attachment', 'name' => $slug, 'numberposts' => 1, 'post_status' => 'inherit']);
	return $a ? $a[0]->ID : 0;
}
function pqb_cat($name) {
	$t = term_exists($name, 'category') ?: wp_insert_term($name, 'category');
	return is_array($t) ? (int) $t['term_id'] : (int) $t;
}
function pqb_link($url, $title, $target = '') { return ['url' => $url, 'title' => $title, 'target' => $target]; }

$posts = [];

/* 1 ---------------------------------------------------------------- */
$posts[] = [
	'slug' => 'umrah-package-price-pakistan',
	'title' => 'Umrah package price from Pakistan: what you are really paying for',
	'heading' => 'Umrah package price from Pakistan: <em>what you are really paying for</em>',
	'cat' => 'Umrah', 'read' => '7 minute read', 'img' => 'kaaba-makkah-night', 'date' => '2026-12-16',
	'seo_title' => 'Umrah Package Price from Pakistan 2026 | Pak Qurtuba Travels',
	'seo_desc' => 'What decides an Umrah package price from Pakistan: flights, Makkah and Madinah hotels, room sharing, season and visa. Learn how to compare quotes fairly.',
	'excerpt' => 'Two Umrah quotes can look very different for the same dates. Here is what actually moves the price, and how to compare packages fairly.',
	'side' => ['Want a clear price?', 'Tell us your dates, city and how many people are travelling. We send a written breakdown.', pqb_link('/package-calculator/', 'Package calculator')],
	'cta' => ['Get a written Umrah <em>price breakdown.</em>', 'No hidden extras. Hotels, flights and visa named in every quote.'],
	'content' => <<<'HTML'
<p class="lead">"How much is Umrah?" is the first question almost every customer asks us, and the honest answer is that it depends on five or six choices you make. Once you understand those choices, you can read any quote, ours or anyone else's, and see exactly where the money goes.</p>

<h2>What is inside a standard Umrah package</h2>
<p>A typical Umrah package from Pakistan includes the same core parts, whoever you book with:</p>
<ul>
<li><strong>Return flights</strong> from your city (Lahore, Karachi, Islamabad and others) to Jeddah or Madinah.</li>
<li><strong>The Umrah visa</strong>, applied for through the Saudi system.</li>
<li><strong>Hotel nights in Makkah and Madinah</strong>, with the split between the two cities stated in the quote.</li>
<li><strong>Transport</strong> between the airport, Makkah and Madinah, usually by bus or private car.</li>
<li><strong>Travel insurance</strong> where it is required for the visa.</li>
</ul>
<p>Meals, ziyarat tours and personal spending are usually extra unless the quote says otherwise. If two packages look far apart in price, check first whether one of them is missing something from this list.</p>

<h2>The five things that move the price most</h2>

<h3>1. Hotel distance from the Haram</h3>
<p>This is the biggest single factor. A hotel facing the Haram can cost several times more than one that is a 15 minute walk or a shuttle ride away. Distance also changes your daily routine, so think about who is travelling before you choose the cheapest option. Our guide on <a href="/choosing-a-hotel-in-makkah/">choosing a hotel in Makkah</a> explains how walking time and slopes matter more than the distance printed on a listing.</p>

<h3>2. Room sharing</h3>
<p>Package prices are quoted per person, and the room type changes that figure a lot. Sharing and quad rooms are the lowest per person. Triple costs more, and a double room is the most expensive because two people carry the full cost of the room. A family of four in a quad room often pays noticeably less per head than two couples in two doubles.</p>

<h3>3. Season</h3>
<p>Ramadan, especially the last ten nights, is the most expensive time of the year for Umrah. School holidays and the weeks around the Islamic new year are also busy. Quieter months bring lower hotel rates and easier flights. See our guide to the <a href="/best-time-for-umrah/">best time for Umrah</a> if your dates are flexible.</p>

<h3>4. Flight and airline</h3>
<p>Direct flights cost more than connecting ones but save hours, which matters with elderly parents or young children. Fares also rise as seats fill, so a package priced today may not hold a month later.</p>

<h3>5. Length of stay</h3>
<p>Every extra night adds hotel cost. Most of our customers choose between 14 and 21 days in total. A shorter trip is cheaper, but leaves less time in Madinah, which many families later wish they had extended.</p>

<h2>How to compare two Umrah quotes</h2>
<div class="table-wrap">
<table class="table">
<caption class="visually-hidden">Checklist for comparing Umrah quotes</caption>
<thead><tr><th scope="col">Check</th><th scope="col">What to look for</th></tr></thead>
<tbody>
<tr><th scope="row">Hotels</th><td>Are both hotels named, with nights in each city?</td></tr>
<tr><th scope="row">Room type</th><td>Is the price per person for sharing, quad, triple or double?</td></tr>
<tr><th scope="row">Flights</th><td>Airline, departure city and dates written down</td></tr>
<tr><th scope="row">Transport</th><td>Bus or private car, and is the Makkah to Madinah transfer included?</td></tr>
<tr><th scope="row">Children</th><td>Are child and infant rates stated, or is it "same as adult"?</td></tr>
<tr><th scope="row">Payment terms</th><td>When is full payment due, and what happens if you cancel?</td></tr>
</tbody>
</table>
</div>
<p>A quote that only says "5 star hotel near Haram" is not a quote. Ask for names.</p>

<h2>Our current prices</h2>
<p>We publish the per person price of every current package, for every room type, on our <a href="/umrah-packages/">Umrah packages</a> page. You can also use the <a href="/package-calculator/">package calculator</a> to add adults, children and infants and see an estimated total for your group in a few seconds. The calculator gives an estimate. Our team confirms the final price once seats and rooms are checked.</p>

<h2>Common questions</h2>
<h3>Is the price per person or per family?</h3>
<p>Umrah packages in Pakistan are almost always priced per person, based on the room type you choose. Multiply by the number of travellers to get your total.</p>
<h3>Why did the price change after a week?</h3>
<p>Airline fares and hotel rates move as seats and rooms sell. A price is only fixed once it is confirmed and paid. This is why we put the date on every quote.</p>
<h3>Can I pay in instalments?</h3>
<p>Payment terms depend on the package and the airline. Most fixed group packages need full payment at booking. Ask our team about the package you are looking at.</p>
HTML,
];

/* 2 ---------------------------------------------------------------- */
$posts[] = [
	'slug' => 'ramadan-umrah-guide',
	'title' => 'Ramadan Umrah: how to plan, when to book and what to expect',
	'heading' => 'Ramadan Umrah: <em>how to plan, when to book and what to expect</em>',
	'cat' => 'Umrah', 'read' => '7 minute read', 'img' => 'masjid-al-haram-makkah-pilgrims', 'date' => '2026-12-18',
	'seo_title' => 'Ramadan Umrah Guide: Plan and Book | Pak Qurtuba Travels',
	'seo_desc' => 'Planning Ramadan Umrah from Pakistan? When to book, first half or last ten nights, hotel choices, crowds, fasting routine and what Ramadan packages include.',
	'excerpt' => 'Ramadan Umrah is the most rewarding and the most demanding time to go. How to choose your dates, hotel and package, and how to book early enough.',
	'side' => ['Planning Ramadan Umrah?', 'Ramadan seats and front row rooms sell out first. Ask us what is still open for your dates.', pqb_link('/umrah-packages/', 'Ramadan packages')],
	'cta' => ['Book Ramadan Umrah <em>before seats run out.</em>', 'We share named hotels, flight dates and room prices in writing.'],
	'content' => <<<'HTML'
<p class="lead">For many families, Ramadan Umrah is something they save and plan for over years. It is also the busiest few weeks of the year in Makkah and Madinah. Going well prepared makes the difference between a tiring trip and the most meaningful one of your life.</p>

<h2>Why Ramadan Umrah is different</h2>
<p>The reward of Umrah in Ramadan is a reason many people choose it, and the atmosphere in the Haram during taraweeh and at iftar is unlike any other time. It also means:</p>
<ul>
<li>Much larger crowds, especially in the last ten nights.</li>
<li>Higher hotel prices, often the highest of the year.</li>
<li>Flights that sell out weeks or months ahead.</li>
<li>A daily routine built around suhoor, fasting, iftar and night prayers.</li>
</ul>

<h2>First half, second half or the last ten nights?</h2>
<div class="table-wrap">
<table class="table">
<caption class="visually-hidden">Comparing Ramadan Umrah periods</caption>
<thead><tr><th scope="col">Period</th><th scope="col">Crowds</th><th scope="col">Price</th><th scope="col">Good for</th></tr></thead>
<tbody>
<tr><th scope="row">First ten days</th><td>Busy</td><td>High</td><td>Families, elderly travellers, first time pilgrims</td></tr>
<tr><th scope="row">Middle ten days</th><td>Very busy</td><td>Higher</td><td>A balance of atmosphere and space</td></tr>
<tr><th scope="row">Last ten nights</th><td>Extremely busy</td><td>Highest</td><td>Those seeking Laylat al Qadr and itikaf, fit adults</td></tr>
</tbody>
</table>
</div>
<p>If you are travelling with older parents, the first half of Ramadan is often the kinder choice. The Haram is still full of life, but moving around is easier and hotel lifts are less crowded at prayer times.</p>

<h2>When to book a Ramadan Umrah package</h2>
<p>Book as early as you can. Fixed group seats on direct flights, and rooms close to the Haram, are the first to go. By the time Ramadan is a few weeks away, the choice is usually limited to further hotels or more expensive flights. Our current <a href="/umrah-packages/">Ramadan Umrah packages</a> show departure and return dates, the hotels in Makkah and Madinah, and the price for each room type.</p>

<h2>Choosing your hotel for Ramadan</h2>
<p>In Ramadan you will walk to the Haram several times a day and night, often while fasting. That makes hotel distance more important than at any other time. A hotel with a shuttle can save money, but shuttles may pause near prayer times when roads close. Read our guide on <a href="/choosing-a-hotel-in-makkah/">choosing a hotel in Makkah</a> before you decide.</p>

<h3>Makkah or Madinah first?</h3>
<p>Many Ramadan packages start in Madinah and finish in Makkah so that travellers are in Makkah for the last nights. Others do the opposite to avoid the heaviest crowds. Check the order in your package if this matters to you.</p>

<h2>A typical day during Ramadan Umrah</h2>
<ul>
<li>Suhoor at the hotel or nearby, then Fajr in the Haram.</li>
<li>Rest in the morning. Many pilgrims sleep after Fajr.</li>
<li>Dhuhr and Asr, with Quran reading in between.</li>
<li>Iftar inside the Haram or at the hotel. Arrive early if you want a place inside.</li>
<li>Isha and taraweeh, and in the last ten nights, qiyam late into the night.</li>
</ul>
<p>Pace yourself. Many people try to do everything in the first few days and are exhausted by the end. Our <a href="/umrah-checklist/">Umrah checklist</a> covers health and packing.</p>

<h2>Common questions</h2>
<h3>Can I perform Umrah on arrival while fasting?</h3>
<p>Yes, many pilgrims do. If you arrive tired, it is fine to rest first and perform Umrah after iftar when you have more energy. Ask a scholar if you have specific questions about your situation.</p>
<h3>Are meals included in Ramadan packages?</h3>
<p>Usually not, unless the package says so. Many hotels offer suhoor and iftar buffets for an extra charge, and food is widely available around the Haram.</p>
<h3>Can I stay for Eid?</h3>
<p>Some packages return before Eid, others after. Eid dates move with the moon sighting, so choose a package whose return date fits your plans.</p>
HTML,
];

/* 3 ---------------------------------------------------------------- */
$posts[] = [
	'slug' => 'how-to-perform-umrah',
	'title' => 'How to perform Umrah: a simple step by step guide',
	'heading' => 'How to perform Umrah: <em>a simple step by step guide</em>',
	'cat' => 'Umrah', 'read' => '8 minute read', 'img' => 'umrah-pilgrims-ihram-tawaf', 'date' => '2026-12-20',
	'seo_title' => 'How to Perform Umrah Step by Step | Pak Qurtuba Travels',
	'seo_desc' => 'How to perform Umrah step by step: ihram and niyyah at the miqat, talbiyah, tawaf, two rakat, Zamzam, sai between Safa and Marwa, and halq or taqsir.',
	'excerpt' => 'Ihram, tawaf, sai and cutting the hair. A plain language walk through of the four parts of Umrah for first time pilgrims.',
	'side' => ['First time going?', 'We brief every first time pilgrim before departure and answer questions on WhatsApp during the trip.', pqb_link('/umrah-packages/', 'Umrah packages')],
	'cta' => ['Ready for your <em>first Umrah?</em>', 'Packages with hotels close to the Haram and a team you can call.'],
	'content' => <<<'HTML'
<p class="lead">Umrah has four main parts: entering ihram, tawaf around the Kaaba, sai between Safa and Marwa, and cutting the hair. Once you understand the order, it is far less daunting than it first seems. This guide is a practical summary for first time pilgrims. For detailed rulings, please learn from a qualified scholar before you travel.</p>

<h2>Step 1: Ihram and intention at the miqat</h2>
<p>Ihram is the sacred state you enter before Umrah. It begins at the miqat, a boundary you must not cross without it. If you fly from Pakistan to Jeddah, your flight passes the miqat in the air, so most pilgrims prepare before boarding or at the airport.</p>
<ul>
<li>Take a bath (ghusl) and, for men, put on the two white unstitched sheets.</li>
<li>Women wear normal modest clothing. There is no special colour.</li>
<li>Make the intention (niyyah) for Umrah when you reach the miqat. The crew usually announces it.</li>
<li>Begin the talbiyah: <em>Labbaik Allahumma labbaik</em>, and keep repeating it until you start tawaf.</li>
</ul>
<h3>What is not allowed in ihram</h3>
<p>While in ihram you avoid perfume, cutting hair or nails, and for men, stitched clothing and covering the head. Women should not cover the face with a niqab or wear gloves. Arguments and bad language are also to be avoided.</p>

<h2>Step 2: Tawaf around the Kaaba</h2>
<p>When you reach the Masjid al Haram, enter with your right foot and make dua. Tawaf is seven circuits around the Kaaba, anticlockwise, starting and ending at the line facing the Black Stone (Hajar al Aswad).</p>
<ul>
<li>Men uncover the right shoulder (idtiba) for this tawaf.</li>
<li>At the start of each circuit, raise your hand towards the Black Stone and say <em>Bismillah, Allahu Akbar</em>.</li>
<li>There is no fixed dua for each round. Pray in your own words and language.</li>
<li>Between the Yemeni corner and the Black Stone, many recite <em>Rabbana atina fid dunya hasanah</em>.</li>
</ul>
<p>If the ground floor is very crowded, you can perform tawaf on the upper floors. It takes longer but is often easier for elderly pilgrims and wheelchairs.</p>

<h2>Step 3: Two rakat and Zamzam</h2>
<p>After tawaf, pray two rakat behind Maqam Ibrahim if there is space, or anywhere in the mosque if it is crowded. Then drink Zamzam water, which is available throughout the Haram.</p>

<h2>Step 4: Sai between Safa and Marwa</h2>
<p>Sai is seven walks between the hills of Safa and Marwa, inside the mosque. Start at Safa and finish at Marwa. Safa to Marwa counts as one, and Marwa back to Safa counts as two.</p>
<ul>
<li>Men walk briskly between the green lights. Women walk at a normal pace.</li>
<li>Make dua on each hill, facing the Kaaba.</li>
<li>The full sai is a few kilometres. Wheelchairs and electric carts are available.</li>
</ul>

<h2>Step 5: Cutting the hair (halq or taqsir)</h2>
<p>Men either shave the head (halq) or shorten the hair across the head (taqsir). Women cut a small length, about a fingertip, from the end of their hair. Your Umrah is now complete and the restrictions of ihram end.</p>

<h2>Practical tips for the day</h2>
<ul>
<li>Plan your Umrah for a quieter time, such as late at night or mid morning, if you arrive tired.</li>
<li>Keep a small bag with water, slippers bag and phone. Shoes are not allowed on the tawaf area carpet.</li>
<li>Agree a meeting point with your family in case you are separated.</li>
<li>Wear comfortable footwear for the walk to the Haram.</li>
</ul>
<p>Before you fly, go through our <a href="/umrah-checklist/">Umrah checklist</a>. If you are taking parents, read our guide to <a href="/umrah-with-elderly-parents/">Umrah with elderly parents</a>.</p>

<h2>Common questions</h2>
<h3>How long does Umrah take?</h3>
<p>Usually between three and five hours, depending on crowds and your pace.</p>
<h3>Can I perform Umrah more than once on the same trip?</h3>
<p>Many pilgrims do, by going out to a miqat such as Masjid Aisha (Taneem) and returning in ihram. Scholars have different views on how often, so ask one you trust.</p>
<h3>What if I lose count of my circuits?</h3>
<p>Go with the lower number you are sure of and continue from there.</p>
HTML,
];

/* 4 ---------------------------------------------------------------- */
$posts[] = [
	'slug' => 'umrah-visa-pakistan',
	'title' => 'Umrah visa from Pakistan: documents, process and common mistakes',
	'heading' => 'Umrah visa from Pakistan: <em>documents, process and common mistakes</em>',
	'cat' => 'Visas', 'read' => '6 minute read', 'img' => 'passport-visa-application', 'date' => '2026-12-22',
	'seo_title' => 'Umrah Visa from Pakistan: Documents | Pak Qurtuba Travels',
	'seo_desc' => 'Umrah visa from Pakistan explained: passport validity, photos, CNIC, vaccinations, the booking link to hotels and flights, and mistakes that delay the visa.',
	'excerpt' => 'What you need for an Umrah visa from Pakistan, how the process works with a package, and the small mistakes that cause delays.',
	'side' => ['Visa questions?', 'Send us a photo of your passport front page and we will tell you if anything needs fixing first.', pqb_link('/visa-services/', 'Visa services')],
	'cta' => ['Let us handle <em>your Umrah visa.</em>', 'Included with every Umrah package we arrange.'],
	'content' => <<<'HTML'
<p class="lead">For most Pakistani pilgrims the Umrah visa is the part of the trip they worry about most, and the part that goes most smoothly when the documents are right from the start. Rules are set by the Saudi authorities and can change, so treat this as a guide and check the current requirements when you book.</p>

<h2>How the Umrah visa works with a package</h2>
<p>When you book an Umrah package with us, the visa is part of it. The application is linked to your hotel bookings and transport in Saudi Arabia, so the visa, hotels and flights are arranged together. You do not need to visit an embassy. We submit the application once your documents and payment are in.</p>

<h2>Documents you will need</h2>
<div class="table-wrap">
<table class="table">
<caption class="visually-hidden">Umrah visa documents from Pakistan</caption>
<thead><tr><th scope="col">Document</th><th scope="col">Notes</th></tr></thead>
<tbody>
<tr><th scope="row">Passport</th><td>Valid for at least six months from your travel date, with blank pages</td></tr>
<tr><th scope="row">Photograph</th><td>Recent, white background, face clearly visible, no glasses</td></tr>
<tr><th scope="row">CNIC or B form</th><td>Copy for adults, B form for children</td></tr>
<tr><th scope="row">Vaccination</th><td>Meningitis vaccination and any other vaccines required at the time</td></tr>
<tr><th scope="row">Relationship proof</th><td>For children travelling with parents, and in some family cases</td></tr>
</tbody>
</table>
</div>

<h2>Step by step</h2>
<ol>
<li>Choose your package, dates and room type.</li>
<li>Send clear scans of passports, photos and CNICs on WhatsApp or by email.</li>
<li>We check the documents and point out anything that could cause a rejection.</li>
<li>Payment is made and we submit the visa with the hotel and transport bookings.</li>
<li>The visa is issued electronically. We send you a copy with your tickets and hotel vouchers.</li>
</ol>
<p>Processing times depend on the Saudi system and the season. Ramadan and school holidays are busiest, so apply early.</p>

<h2>Mistakes that delay visas</h2>
<ul>
<li><strong>Passport expiring soon.</strong> Renew it first. Six months validity is the safe minimum.</li>
<li><strong>Name spellings that do not match</strong> between the passport and the ticket.</li>
<li><strong>Poor photos</strong> taken on a phone against a coloured wall.</li>
<li><strong>Booking flights separately</strong> with dates that do not match the hotel and visa dates.</li>
<li><strong>Leaving it late</strong> in peak season.</li>
</ul>

<h2>Women and children</h2>
<p>Rules for women travelling for Umrah have changed in recent years and are set by the Saudi authorities. Read our guide on <a href="/umrah-for-women/">Umrah for women</a>, and ask us about the current rules for your group when you book. Children need their own passport and visa, even infants.</p>

<h2>Travelling from the UK or abroad?</h2>
<p>If you live outside Pakistan, the visa route can be different. Our guide on <a href="/umrah-from-the-uk/">Umrah from the UK</a> covers that. For other countries, see our <a href="/visa-services/">visa services</a> page.</p>

<h2>Common questions</h2>
<h3>Can I get an Umrah visa without a package?</h3>
<p>Saudi Arabia has introduced other visa routes in recent years, and the options change. Booking through a package keeps the visa, hotels and transport linked, which is the simplest route for most families.</p>
<h3>Can I visit other Saudi cities on an Umrah visa?</h3>
<p>This depends on the visa type and rules at the time. Ask us before you plan extra travel.</p>
HTML,
];

/* 5 ---------------------------------------------------------------- */
$posts[] = [
	'slug' => 'umrah-with-elderly-parents',
	'title' => 'Umrah with elderly parents: a practical planning guide',
	'heading' => 'Umrah with elderly parents: <em>a practical planning guide</em>',
	'cat' => 'Umrah', 'read' => '6 minute read', 'img' => 'masjid-nabawi-courtyard-madinah', 'date' => '2026-12-24',
	'seo_title' => 'Umrah with Elderly Parents: Tips | Pak Qurtuba Travels',
	'seo_desc' => 'Planning Umrah with elderly parents: choosing hotels near the Haram, wheelchairs for tawaf and sai, medicines, flights, rest days and what to tell your agent.',
	'excerpt' => 'Taking your mother or father for Umrah is a gift. Plan the hotel, wheelchair, medicines and pace so the trip stays a blessing, not an ordeal.',
	'side' => ['Travelling with parents?', 'Tell us about mobility and health needs. We suggest hotels with short, flat walks and good lifts.', pqb_link('/hotel-reservations/', 'Hotel reservations')],
	'cta' => ['A comfortable Umrah <em>for your parents.</em>', 'Short walks, the right rooms and a team you can call.'],
	'content' => <<<'HTML'
<p class="lead">Many of the families we arrange Umrah for are sons and daughters taking a parent for the first time. It is one of the most rewarding trips you can make together. With a little planning around the hotel, mobility and medicines, it can also be a comfortable one.</p>

<h2>Choose the hotel for the walk, not the stars</h2>
<p>For elderly travellers the walk to the Haram matters more than anything else in the package. Five prayers a day means five return walks. A closer hotel, even at a lower star rating, is often better than a grand hotel on a slope.</p>
<ul>
<li>Ask for the walking time and whether the route is flat.</li>
<li>Ask about lifts. Busy lifts at prayer times can mean long waits.</li>
<li>A lower floor can be easier when lifts are crowded.</li>
<li>Consider the first half of Ramadan or a quieter month instead of peak dates.</li>
</ul>
<p>Our guide to <a href="/choosing-a-hotel-in-makkah/">choosing a hotel in Makkah</a> goes into more detail.</p>

<h2>Wheelchairs for tawaf and sai</h2>
<p>Wheelchairs are available at the Haram, and there are electric carts on the upper floors for tawaf and sai. You can also bring a light folding wheelchair from home, which is useful at airports and around the hotel. Book airport wheelchair assistance with the airline when you book the ticket, not on the day.</p>

<h2>Medicines and health</h2>
<ul>
<li>Carry enough medicine for the whole trip plus a few extra days, in hand luggage.</li>
<li>Keep a doctor's note listing conditions and prescriptions, in English.</li>
<li>Pack a small kit: blood pressure or sugar monitor if used, pain relief, rehydration salts, plasters.</li>
<li>Drink water often. Heat and long walks dehydrate older people quickly.</li>
<li>Get the required vaccinations in good time.</li>
</ul>

<h2>Flights and the first day</h2>
<p>A direct flight saves hours of waiting. If your flight lands late at night, consider booking the hotel from the night before so your parents can rest before performing Umrah. There is no need to rush to the Haram the moment you arrive. Read our step by step guide on <a href="/how-to-perform-umrah/">how to perform Umrah</a> together before you travel, so the day itself feels familiar.</p>

<h2>Pace the trip</h2>
<p>Build in rest. Many elderly pilgrims pray some prayers in the hotel or nearby courtyards on busy days, and go to the Haram for the prayers that matter most to them. Madinah is usually gentler than Makkah, so a longer stay in Madinah can help.</p>

<h2>What to tell your travel agent</h2>
<ul>
<li>Age and any mobility limits.</li>
<li>Whether a wheelchair will be needed at airports.</li>
<li>Room preferences, such as twin beds or a room near the lift.</li>
<li>Dietary needs.</li>
</ul>
<p>We use this to choose hotels and rooms, and to brief the transport team. See our <a href="/umrah-packages/">Umrah packages</a> or send us your details.</p>

<h2>Common questions</h2>
<h3>Is there an age limit for Umrah?</h3>
<p>Elderly pilgrims perform Umrah every day. Health requirements are set by the Saudi authorities and can change, so check with us and your doctor before booking.</p>
<h3>Can someone else push the wheelchair during tawaf?</h3>
<p>Yes. Family members can push, and paid helpers are also available at the Haram.</p>
HTML,
];

/* 6 ---------------------------------------------------------------- */
$posts[] = [
	'slug' => 'umrah-for-women',
	'title' => 'Umrah for women: rules, clothing and practical advice',
	'heading' => 'Umrah for women: <em>rules, clothing and practical advice</em>',
	'cat' => 'Umrah', 'read' => '6 minute read', 'img' => 'green-dome-masjid-nabawi-madinah', 'date' => '2026-12-26',
	'seo_title' => 'Umrah for Women: Rules and Ihram | Pak Qurtuba Travels',
	'seo_desc' => 'Umrah for women from Pakistan: current travel rules, what to wear in ihram, menstruation, the Rawdah in Madinah, safety in crowds and booking with a group.',
	'excerpt' => 'What women should know before Umrah: travel rules, ihram clothing, what to do during menstruation, Rawdah visits and staying comfortable in the crowds.',
	'side' => ['Questions about travelling?', 'Our team will explain the current rules for your group before you book.', pqb_link('/contact/', 'Contact us')],
	'cta' => ['Plan your Umrah <em>with confidence.</em>', 'Clear answers on rules, rooms and group travel.'],
	'content' => <<<'HTML'
<p class="lead">Women make up a large share of the pilgrims we arrange Umrah for every year: mothers, daughters, sisters and wives. Most of their questions are the same, so we have put the answers in one place. For religious rulings, please ask a scholar you trust.</p>

<h2>Travel rules for women</h2>
<p>The rules for women travelling to Saudi Arabia for Umrah are set by the Saudi authorities and have changed in recent years. In the past a mahram was always required. Today the requirements are different, and they may change again. When you contact us, tell us who is travelling and we will explain the rules that apply to your group at the time of booking.</p>
<p>Separately from the visa rules, many families and scholars still prefer women to travel with a mahram or within a trusted family group. That is a personal and religious decision.</p>

<h2>What women wear in ihram</h2>
<ul>
<li>There is no special ihram dress for women. Wear loose, modest clothing that covers the body.</li>
<li>Any colour is fine. Many women choose white or light colours for comfort in the heat.</li>
<li>The face and hands are not covered with a niqab or gloves during ihram.</li>
<li>Comfortable walking shoes or sandals are essential.</li>
</ul>
<p>The same restrictions on perfume and cutting hair or nails apply to women as to men.</p>

<h2>Menstruation and Umrah</h2>
<p>A woman on her period can enter ihram but should not perform tawaf until it ends. She can wait in Makkah and perform Umrah afterwards. If your trip is short, plan your dates with this in mind and speak to a scholar about your situation. Some women consult a doctor about delaying their period before travel.</p>

<h2>Visiting the Rawdah in Madinah</h2>
<p>Women have separate times for visiting the Rawdah in Masjid an Nabawi, and a permit is booked through the official app. Times and the process change, so check close to your trip. Our team can help you book the slot once you are in Madinah.</p>

<h2>Staying comfortable in the crowds</h2>
<ul>
<li>Tawaf on the upper floors is less crowded and calmer.</li>
<li>Women have separate prayer areas. Agree a meeting point with your family outside your gate.</li>
<li>Carry a phone with roaming or a local SIM, and keep the hotel name written down.</li>
<li>Late night and mid morning are often quieter times for tawaf.</li>
</ul>

<h2>Rooms and groups</h2>
<p>Sharing rooms are the lowest price per person, but some women prefer to share only with family. Tell us your preference and we will arrange the rooms accordingly. Read our guide on <a href="/umrah-package-price-pakistan/">Umrah package prices</a> to see how room type changes the cost, and go through the <a href="/umrah-checklist/">Umrah checklist</a> before you pack.</p>

<h2>Common questions</h2>
<h3>Can women cut their own hair to finish Umrah?</h3>
<p>Yes. A woman cuts a small length, about a fingertip, from the end of her hair, in private.</p>
<h3>Do women do the fast walk in sai?</h3>
<p>No. The brisk walk between the green lights is for men only. Women walk at a normal pace.</p>
HTML,
];

/* 7 ---------------------------------------------------------------- */
$posts[] = [
	'slug' => 'ziyarat-places-makkah-madinah',
	'title' => 'Ziyarat in Makkah and Madinah: places worth visiting',
	'heading' => 'Ziyarat in Makkah and Madinah: <em>places worth visiting</em>',
	'cat' => 'Umrah', 'read' => '7 minute read', 'img' => 'hajj-pilgrims-arafat', 'date' => '2026-12-27',
	'seo_title' => 'Ziyarat Places in Makkah and Madinah | Pak Qurtuba Travels',
	'seo_desc' => 'A guide to ziyarat in Makkah and Madinah: Jabal al Nour, Arafat, Mina, Masjid Quba, Uhud, Masjid al Qiblatain and Jannat al Baqi, with timing tips.',
	'excerpt' => 'The historical places most pilgrims visit in Makkah and Madinah, what each one is known for, and how to fit ziyarat into your stay.',
	'side' => ['Want ziyarat arranged?', 'We can add a guided ziyarat tour by car or bus to your package. Ask for the price.', pqb_link('/transportation/', 'Transportation')],
	'cta' => ['Add ziyarat <em>to your Umrah.</em>', 'Guided tours in Makkah and Madinah, arranged with your package.'],
	'content' => <<<'HTML'
<p class="lead">After Umrah, most pilgrims want to see the places connected to the life of the Prophet, peace be upon him, and the early history of Islam. These visits are called ziyarat. They are not part of the rites of Umrah, but they bring the history you have read about to life.</p>

<h2>Ziyarat in Makkah</h2>

<h3>Jabal al Nour and the Cave of Hira</h3>
<p>The mountain where the first revelation came. The climb to the cave is steep and takes around an hour each way, so it suits fit adults. Most tours stop at the foot of the mountain.</p>

<h3>Jabal Thawr</h3>
<p>The mountain with the cave where the Prophet and Abu Bakr sheltered during the migration to Madinah. Like Hira, it is a hard climb.</p>

<h3>Arafat, Muzdalifah and Mina</h3>
<p>The sites of Hajj. Outside the Hajj season they are quiet, and many pilgrims visit Jabal al Rahmah at Arafat. Seeing them helps you understand Hajj if you plan to go in future. Read more on our <a href="/hajj-packages/">Hajj packages</a> page.</p>

<h3>Masjid Aisha (Taneem)</h3>
<p>The nearest miqat for those who want to enter ihram again for another Umrah.</p>

<h2>Ziyarat in Madinah</h2>

<h3>Masjid Quba</h3>
<p>The first mosque built in Islam. Praying two rakat here carries great reward, and many pilgrims go on a Saturday morning following the Sunnah.</p>

<h3>Mount Uhud and the martyrs' graveyard</h3>
<p>The site of the Battle of Uhud, where Hamza, the uncle of the Prophet, and other companions are buried.</p>

<h3>Masjid al Qiblatain</h3>
<p>The mosque where the direction of prayer was changed from Jerusalem to Makkah.</p>

<h3>Jannat al Baqi</h3>
<p>The cemetery next to Masjid an Nabawi, where many family members and companions of the Prophet are buried. Visiting hours are limited and usually after Fajr and Asr.</p>

<h3>The Seven Mosques and the Trench</h3>
<p>Small mosques near the site of the Battle of the Trench (Khandaq).</p>

<h2>How to plan your ziyarat</h2>
<div class="table-wrap">
<table class="table">
<caption class="visually-hidden">Ziyarat planning tips</caption>
<thead><tr><th scope="col">City</th><th scope="col">Time needed</th><th scope="col">Best time</th></tr></thead>
<tbody>
<tr><th scope="row">Makkah</th><td>Half a day</td><td>Early morning, after Fajr, before the heat</td></tr>
<tr><th scope="row">Madinah</th><td>Half a day</td><td>Morning, with Quba first</td></tr>
</tbody>
</table>
</div>
<p>Ziyarat is not part of a standard package unless stated. We can arrange a guided tour by car for families, or by bus for groups. It is worth doing it with someone who knows the history, rather than a driver who only stops at the gates.</p>

<h2>A note on etiquette</h2>
<p>These places are visited to remember and reflect. Scholars caution against practices with no basis, such as taking soil or stones, tying threads, or praying towards graves. Keep the visit simple and respectful.</p>
<p>Planning your trip? See our <a href="/umrah-packages/">Umrah packages</a> or read <a href="/how-to-perform-umrah/">how to perform Umrah</a>.</p>

<h2>Common questions</h2>
<h3>Is ziyarat compulsory?</h3>
<p>No. It is not part of Umrah or Hajj. It is an optional visit to historical places.</p>
<h3>Can women visit Jannat al Baqi?</h3>
<p>Access rules for women at Baqi have changed over time. Ask locally or check with us before your visit.</p>
HTML,
];

/* 8 ---------------------------------------------------------------- */
$posts[] = [
	'slug' => 'best-time-for-umrah',
	'title' => 'Best time for Umrah: weather, crowds and prices month by month',
	'heading' => 'Best time for Umrah: <em>weather, crowds and prices</em>',
	'cat' => 'Umrah', 'read' => '6 minute read', 'img' => 'masjid-al-haram-makkah-pilgrims', 'date' => '2026-12-28',
	'seo_title' => 'Best Time for Umrah: Weather and Prices | Pak Qurtuba',
	'seo_desc' => 'When is the best time for Umrah from Pakistan? Compare Ramadan, winter and summer for weather, crowds and package prices, and choose dates that suit your group.',
	'excerpt' => 'Ramadan, winter or the quiet months? How weather, crowds and prices change through the year, so you can pick the right time for your Umrah.',
	'side' => ['Flexible dates?', 'Tell us roughly when you can travel. We will suggest the dates with the best value.', pqb_link('/package-calculator/', 'Package calculator')],
	'cta' => ['Find the right dates <em>for your Umrah.</em>', 'Honest advice on season, price and hotels.'],
	'content' => <<<'HTML'
<p class="lead">There is no wrong time to perform Umrah. It can be done in any month outside the days of Hajj. But the month you choose changes the weather, the crowds and the price of your package, sometimes by a lot. Here is how the year usually looks.</p>

<h2>The year at a glance</h2>
<div class="table-wrap">
<table class="table">
<caption class="visually-hidden">Umrah seasons compared</caption>
<thead><tr><th scope="col">Season</th><th scope="col">Weather in Makkah</th><th scope="col">Crowds</th><th scope="col">Prices</th></tr></thead>
<tbody>
<tr><th scope="row">Ramadan</th><td>Depends on the year</td><td>Highest</td><td>Highest</td></tr>
<tr><th scope="row">Winter (November to February)</th><td>Warm days, mild nights</td><td>Busy, especially school holidays</td><td>Medium to high</td></tr>
<tr><th scope="row">Spring (March to April)</th><td>Warming up</td><td>Medium</td><td>Medium</td></tr>
<tr><th scope="row">Summer (May to September)</th><td>Very hot</td><td>Lower</td><td>Often the lowest</td></tr>
<tr><th scope="row">Around Hajj</th><td>Hot</td><td>Umrah visas pause for Hajj</td><td>Not available</td></tr>
</tbody>
</table>
</div>
<p>Ramadan moves about 11 days earlier every year because it follows the Islamic calendar, so the weather in Ramadan changes from year to year.</p>

<h2>Ramadan</h2>
<p>The most rewarding and the most crowded. Book months ahead. Read our <a href="/ramadan-umrah-guide/">Ramadan Umrah guide</a> for help choosing between the first half and the last ten nights.</p>

<h2>Winter: the most popular choice from Pakistan</h2>
<p>December and January are popular with Pakistani families because of the pleasant weather and winter school holidays. Prices are moderate, but seats on direct flights fill fast in the holiday weeks. Our current <a href="/umrah-packages/">Umrah 2026 packages</a> depart in January.</p>

<h2>Summer: lower prices, real heat</h2>
<p>Summer temperatures in Makkah often pass 40°C. Hotels are cheaper and the Haram is calmer, so it suits healthy adults on a budget who can rest during the hottest hours. It is harder for elderly travellers and young children.</p>

<h2>How to choose</h2>
<ul>
<li><strong>Travelling with elderly parents?</strong> Winter or the first half of Ramadan. See <a href="/umrah-with-elderly-parents/">Umrah with elderly parents</a>.</li>
<li><strong>Lowest budget?</strong> Summer or the quieter months after the Hajj season reopens.</li>
<li><strong>Children in school?</strong> Winter holidays, booked early.</li>
<li><strong>Spiritual focus above all?</strong> Ramadan, ideally the last ten nights if you are fit.</li>
</ul>

<h2>Common questions</h2>
<h3>When does the Umrah season reopen after Hajj?</h3>
<p>Umrah visas usually pause around the Hajj period and reopen afterwards. Exact dates are announced by the Saudi authorities each year.</p>
<h3>How far ahead should I book?</h3>
<p>For Ramadan and winter holidays, as early as possible. For quieter months, a few weeks is often enough, but earlier still gives more choice.</p>
<h3>Is Friday a good day to arrive?</h3>
<p>Friday is the busiest day at the Haram. If you can, arrive on another day for your first Umrah.</p>
HTML,
];

$n = 0;
foreach ($posts as $p) {
	$existing = get_page_by_path($p['slug'], OBJECT, 'post');
	$arr = [
		'post_type' => 'post', 'post_status' => 'publish', 'post_name' => $p['slug'], 'post_title' => $p['title'],
		'post_content' => $p['content'], 'post_excerpt' => $p['excerpt'],
		'post_date' => $p['date'] . ' 09:00:00', 'post_category' => [pqb_cat($p['cat'])],
	];
	if ($existing) $arr['ID'] = $existing->ID;
	$id = wp_insert_post(wp_slash($arr), true);
	if (is_wp_error($id)) { echo 'ERR ' . $p['slug'] . ': ' . $id->get_error_message() . "\n"; continue; }
	if ($img = pqb_img($p['img'])) set_post_thumbnail($id, $img);
	$crumb = trim(strtok(wp_strip_all_tags($p['title']), ':'));
	update_post_meta($id, '_pq_crumbs', wp_slash(wp_json_encode([['Home', '/'], ['Travel guides', '/blog/'], [$crumb, null]])));
	update_post_meta($id, '_yoast_wpseo_title', $p['seo_title']);
	update_post_meta($id, '_yoast_wpseo_metadesc', $p['seo_desc']);
	$f = [
		'guide_heading' => $p['heading'], 'guide_author' => 'Pak Qurtuba Travels team',
		'guide_card_kicker' => $p['cat'] . ' · ' . $p['read'], 'guide_card_title' => $p['title'],
		'guide_side_title' => $p['side'][0], 'guide_side_text' => $p['side'][1], 'guide_side_button' => $p['side'][2],
		'guide_cta_title' => $p['cta'][0], 'guide_cta_text' => $p['cta'][1],
		'guide_cta_button' => pqb_link('{whatsapp}', 'WhatsApp', '_blank'), 'guide_cta_button_2' => pqb_link('/contact/', 'Send an enquiry'),
	];
	foreach ($f as $k => $v) update_field($k, $v, $id);
	echo ($existing ? 'updated ' : 'created ') . $id . ' /' . $p['slug'] . '/ title ' . strlen($p['seo_title']) . ' desc ' . strlen($p['seo_desc']) . "\n";
	$n++;
}
echo "$n guides\n";
