const fixtures = [
  { sport: "Futsal", category: "Men's Group Stage", teamA: "SI262", teamB: "SI261", date: "Today, 7 Dec", time: "5:00 PM", venue: "Gelanggang Futsal A" },
  { sport: "Badminton", category: "Mixed Doubles", teamA: "SI260", teamB: "SI263", date: "Today, 7 Dec", time: "8:30 PM", venue: "Dewan Serbaguna, Court 1" },
  { sport: "Volleyball", category: "Women's Match", teamA: "SI261", teamB: "SI263", date: "Tue, 8 Dec", time: "5:15 PM", venue: "Court Volleyball Terbuka" },
  { sport: "Badminton", category: "Men's Singles", teamA: "SI262", teamB: "SI260", date: "Wed, 9 Dec", time: "8:30 PM", venue: "Dewan Serbaguna, Court 2" },
  { sport: "Futsal", category: "Semi-Final", teamA: "SI260", teamB: "SI261", date: "Thu, 10 Dec", time: "5:30 PM", venue: "Gelanggang Futsal B" },
  { sport: "Volleyball", category: "Men's Match", teamA: "SI262", teamB: "SI263", date: "Fri, 11 Dec", time: "4:45 PM", venue: "Court Volleyball Terbuka" }
];

let currentSport = "all";
let currentCourse = "all";
let currentSearch = "";

const fixtureList = document.getElementById("fixtureList");
const fixtureSummary = document.getElementById("fixtureSummary");
const sportButtons = document.querySelectorAll("#sportButtons button");
const courseFilter = document.getElementById("courseFilter");
const searchForm = document.getElementById("searchForm");
const searchInput = document.getElementById("searchInput");

function renderFixtures() {
  const filtered = fixtures.filter((item) => {
    const sportOk = currentSport === "all" || item.sport === currentSport;
    const courseOk = currentCourse === "all" || item.teamA === currentCourse || item.teamB === currentCourse;
    const searchOk =
      !currentSearch ||
      item.sport.toLowerCase().includes(currentSearch) ||
      item.category.toLowerCase().includes(currentSearch) ||
      item.teamA.toLowerCase().includes(currentSearch) ||
      item.teamB.toLowerCase().includes(currentSearch) ||
      item.venue.toLowerCase().includes(currentSearch);
    return sportOk && courseOk && searchOk;
  });

  fixtureSummary.textContent = `Showing ${filtered.length} ${filtered.length === 1 ? "match" : "matches"}`;

  if (!filtered.length) {
    fixtureList.innerHTML = `<div class="p-4 text-center text-muted">No matches match your filter.</div>`;
    return;
  }

  fixtureList.innerHTML = filtered
    .map(
      (item) => `
      <div class="fixture-row">
        <div class="fixture-sport">
          <div class="fw-semibold">${item.sport}</div>
          <small class="text-muted">${item.category}</small>
        </div>

        <div class="fixture-teams">
          <span>${item.teamA}</span>
          <span class="fixture-vs">VS</span>
          <span>${item.teamB}</span>
        </div>

        <div class="fixture-when">
          <div class="fw-semibold">${item.date} • ${item.time}</div>
          <small class="text-muted">${item.venue}</small>
        </div>
      </div>`
    )
    .join("");
}

sportButtons.forEach((btn) => {
  btn.addEventListener("click", () => {
    sportButtons.forEach((b) => b.classList.remove("active"));
    btn.classList.add("active");
    currentSport = btn.dataset.sport;
    renderFixtures();
  });
});

courseFilter.addEventListener("change", (e) => {
  currentCourse = e.target.value;
  renderFixtures();
});

searchForm.addEventListener("submit", (e) => {
  e.preventDefault();
  currentSearch = searchInput.value.trim().toLowerCase();
  renderFixtures();
});

searchInput.addEventListener("input", (e) => {
  currentSearch = e.target.value.trim().toLowerCase();
  renderFixtures();
});

renderFixtures();