/** Airports and example routes drawn on the homepage map. Coordinates are [lon, lat]. */
window.PQ.data.AIRPORTS = {
  LHE: { name: 'Lahore', at: [74.4, 31.5], hub: true },
  KHI: { name: 'Karachi', at: [67.2, 24.9], hub: true },
  ISB: { name: 'Islamabad', at: [72.8, 33.6], hub: true },
  JED: { name: 'Jeddah', at: [39.2, 21.7], label: 'right' },
  MED: { name: 'Madinah', at: [39.7, 24.6], label: 'left' },
  DXB: { name: 'Dubai', at: [55.4, 25.3] },
  IST: { name: 'Istanbul', at: [28.8, 41.3] },
  LHR: { name: 'London', at: [-0.5, 51.5] },
  MAN: { name: 'Manchester', at: [-2.3, 53.4], label: 'left' },
  JFK: { name: 'New York', at: [-73.8, 40.6] },
  KUL: { name: 'Kuala Lumpur', at: [101.7, 2.7] },
};

window.PQ.data.ROUTES = ['LHE-JED', 'MAN-JED', 'KHI-MED', 'LHR-ISB', 'ISB-DXB', 'JFK-LHE', 'IST-ISB', 'KHI-KUL'];
