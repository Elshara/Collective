// Tells whether there is nothing in an element that anybody could see.
//
//     isEmpty(paragraph)
export default function isEmpty(element) {
  return !element.textContent.replace(/[\u200b\s]/g, '') && !element.querySelector('img, video, audio, iframe, hr, math, svg, input, table, [data-keeps], [id]:empty');
}
