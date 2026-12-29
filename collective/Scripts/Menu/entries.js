// Returns the entries of one menu that somebody can go to, without those of the menus inside of it.
export default function entries(list) {
  return [...list.querySelectorAll('[role^=menuitem]')].filter(one => one.closest('[role=menu]') === list && !one.closest('[hidden]'));
}
