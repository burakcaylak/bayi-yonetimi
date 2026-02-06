document.addEventListener('click', function (event) {
  const addBtn = event.target.closest('.add-dealer');
  if (addBtn) {
    event.preventDefault();
    const city = addBtn.dataset.city;
    const container = document.querySelector('.bayiler-dealers[data-city="' + city + '"]');
    const template = document.getElementById('bayiler-dealer-template');
    if (!container || !template) return;

    const index = container.querySelectorAll('.bayiler-dealer').length;
    let html = template.innerHTML;
    html = html.replace(/__CITY__/g, city).replace(/__INDEX__/g, String(index));

    const wrapper = document.createElement('div');
    wrapper.innerHTML = html.trim();
    container.appendChild(wrapper.firstChild);
  }

  const removeBtn = event.target.closest('.remove-dealer');
  if (removeBtn) {
    event.preventDefault();
    const row = removeBtn.closest('.bayiler-dealer');
    if (row) row.remove();
  }
});
