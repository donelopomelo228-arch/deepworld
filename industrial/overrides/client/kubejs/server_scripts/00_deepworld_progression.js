// DeepWorld Industrial alpha progression hooks.
ServerEvents.recipes(event => {
  // Reserved for gated recipes. Keep vanilla/mod recipes untouched in alpha.
});

PlayerEvents.loggedIn(event => {
  if (!event.player.stages.has('deepworld_welcome')) {
    event.player.tell('§6Добро пожаловать в DeepWorld Industrial!');
    event.player.stages.add('deepworld_welcome');
  }
});
