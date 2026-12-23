/**
 * Pre-written assistant conversations for the design preview.
 * Each intent: keywords to match, a reply (trusted HTML written here, never user input)
 * and follow-up suggestion chips. Replace or extend freely; the engine reads this list.
 */
(function (PQ) {
  'use strict';

  const greeting = {
    reply: '<p>Assalamu alaikum, and welcome to Pak Qurtuba Travels.</p><p>I can answer common questions about Umrah, Hajj, flights, visas and hotels, or connect you with our team. What would you like to know?</p>',
    chips: ['Umrah packages', 'Hajj 2027', 'Book a flight', 'Visa help', 'Talk to a person'],
  };

  const fallback = {
    reply: '<p>I am a demonstration assistant, so I can only answer a few common questions for now.</p><p>For anything specific, our team can help you directly on WhatsApp or by phone.</p>',
    chips: ['Talk to a person', 'Umrah packages', 'Visa help'],
  };

  const intents = [
    {
      id: 'umrah',
      keywords: ['umrah', 'umra', 'umrah package', 'umrah packages'],
      reply: '<p>We arrange Umrah for individuals, families and groups. Packages usually include:</p><ul><li>Umrah visa processing</li><li>Return flights</li><li>Hotels in Makkah and Madinah</li><li>Airport and intercity transfers</li><li>Ziyarat, if you want it</li></ul><p>Prices depend on your dates, departure city and how close you want to stay to the Haram. Shall I explain hotel distances or how to get a quote?</p>',
      chips: ['Hotel distances', 'How do I get a quote?', 'Ramadan Umrah'],
    },
    {
      id: 'hotel-distance',
      keywords: ['distance', 'walk', 'close', 'near haram', 'hotel distance', 'hotel distances', 'haram'],
      reply: '<p>We list the approximate walking distance for every hotel. As a rough guide:</p><ul><li><strong>Close to the Haram:</strong> a few minutes on foot, the highest prices</li><li><strong>Short walk:</strong> roughly 10 to 15 minutes, good value for most families</li><li><strong>Budget:</strong> a longer walk or a hotel shuttle</li></ul><p>If anyone in your group has difficulty walking, tell us and we will suggest suitable hotels.</p>',
      chips: ['How do I get a quote?', 'Umrah packages', 'Talk to a person'],
    },
    {
      id: 'ramadan',
      keywords: ['ramadan', 'ramazan', 'last ten', 'itikaf'],
      reply: '<p>Ramadan, especially the last ten nights, is the busiest time of the year in Makkah and Madinah. Hotels near the Haram fill early and prices rise, so we suggest enquiring three to four months ahead.</p>',
      chips: ['How do I get a quote?', 'Talk to a person'],
    },
    {
      id: 'hajj',
      keywords: ['hajj', 'haj', 'hajj 2027', 'pilgrimage'],
      reply: '<p>Hajj places and rules are set each year by the Saudi authorities and, for Pakistani pilgrims, by the Ministry of Religious Affairs.</p><p>We can explain what applies to you, help with registration and keep you updated as the season is confirmed. Would you like to register your interest?</p>',
      chips: ['Register interest', 'Talk to a person'],
    },
    {
      id: 'flights',
      keywords: ['flight', 'flights', 'ticket', 'tickets', 'fare', 'airline', 'book a flight'],
      reply: '<p>We book international and domestic flights, one way, return or multi city.</p><p>Share your route, dates and number of passengers and our team will check current fares across airlines. Fares change daily, so we always confirm the price before you pay.</p>',
      chips: ['How do I get a quote?', 'Domestic flights', 'Talk to a person'],
    },
    {
      id: 'domestic',
      keywords: ['domestic', 'skardu', 'gilgit', 'karachi to', 'lahore to', 'islamabad to'],
      reply: '<p>We book domestic flights between Karachi, Lahore, Islamabad, Peshawar, Quetta, Multan, Skardu, Gilgit and other cities. Northern routes can be affected by weather, so we also help with rebooking if a flight is cancelled.</p>',
      chips: ['How do I get a quote?', 'Talk to a person'],
    },
    {
      id: 'visa',
      keywords: ['visa', 'visas', 'documents', 'passport', 'embassy', 'visa help'],
      reply: '<p>We help with visas for Saudi Arabia (Umrah and visit), the UAE, Turkey, Azerbaijan, Malaysia, the UK, Schengen countries and others.</p><p>We send a checklist for your visa type, review your documents and support the submission. The final decision is always made by the embassy or immigration authority.</p>',
      chips: ['Umrah visa documents', 'Talk to a person'],
    },
    {
      id: 'umrah-visa-docs',
      keywords: ['umrah visa', 'umrah visa documents', 'documents for umrah'],
      reply: '<p>Usually you will need:</p><ul><li>A passport valid for at least six months</li><li>A recent photograph with a white background</li><li>Your CNIC or residence permit details</li><li>Vaccination records where required</li></ul><p>Requirements change from time to time, so our team will confirm the current list with your quote.</p>',
      chips: ['How do I get a quote?', 'Umrah packages'],
    },
    {
      id: 'quote',
      keywords: ['quote', 'price', 'cost', 'how much', 'rate', 'rates', 'how do i get a quote', 'register interest', 'book'],
      reply: '<p>The quickest way is to fill in the short enquiry form on this page or message us on WhatsApp with:</p><ul><li>Service and destination</li><li>Departure city and travel month</li><li>Number of travellers</li></ul><p>We will reply with options and a written quote. A booking is only confirmed once our team confirms it in writing.</p>',
      chips: ['Open the enquiry form', 'Talk to a person'],
      action: { label: 'Open the enquiry form', href: 'index#enquire' },
    },
    {
      id: 'human',
      keywords: ['person', 'human', 'agent', 'call', 'phone', 'whatsapp', 'talk', 'contact', 'talk to a person'],
      reply: '<p>Of course. You can reach our team directly:</p><p><a href="{whatsapp}" target="_blank" rel="noopener">WhatsApp us</a> or call <a href="{phone}">{phoneDisplay}</a>.</p><p>When this assistant goes live, it will also be able to book a call back at a time that suits you.</p>',
      chips: ['Umrah packages', 'Visa help'],
    },
    {
      id: 'thanks',
      keywords: ['thanks', 'thank you', 'jazakallah', 'shukriya'],
      reply: '<p>You are welcome. If you need anything else, just ask.</p>',
      chips: ['Umrah packages', 'Talk to a person'],
    },
  ];

  PQ.data.chat = { greeting, fallback, intents };
})(window.PQ);
