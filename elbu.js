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
