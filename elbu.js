/*
 * functions for mobile page header menu
 */
function openDropdownMenu(menuName) {
  document.getElementById(menuName + 'Wrapper')
      .classList.add('dropdownMenuWrapperVisible');
}

function closeDropdownMenu(menuName) {
  document.getElementById(menuName + 'Wrapper')
      .classList.remove('dropdownMenuWrapperVisible');
}


/*
 * functions for weekday name display in date selectors
 */
function setDateSelDayname(selectorId) {
  try {
    // get the <span> element whose contents will be set to the day name
    var daynameElem = document.getElementById('dateSelDayname' + selectorId);

    // get selected date from the dropdown list boxes next to the day name field
    var daySelector   = daynameElem.nextSibling;
    var day           = daySelector.selectedOptions[0].value;
    var monthSelector = daySelector.nextSibling;
    var month         = monthSelector.selectedOptions[0].value;
    var yearSelector  = monthSelector.nextSibling;
    var year          = yearSelector.selectedOptions[0].value;

    // derive weekday name abbreviation from date and write it out
    daynameElem.innerHTML =
      new Intl.DateTimeFormat(guiLanguage,
                              {weekday: 'short'})
                                      .format(new Date(year, month - 1, day))
      + ".,&nbsp;";
  }
  catch (err) {
    // this should not happen as long as element IDs are used consistently
    console.log('Error initializing date selector "' + selectorId +
                '": ' + err.message);
  }
} // function setDateSelDayname()
