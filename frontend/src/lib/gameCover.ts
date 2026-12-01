import { Game } from '../types';

const localCovers: Record<string, string> = {
  'spider-man-2': 'spider-man-2.jpg',
  'elden-ring': 'elden-ring.jpg',
  'ea-fc-24': 'ea-fc-24.jpg',
  'cod-mw3': 'cod-mw3.jpg',
  'zelda-totk': 'zelda-totk.jpg',
  'gran-turismo-7': 'gran-turismo-7.jpg',
  'cyberpunk-2077': 'cyberpunk-2077.jpg',
  'hogwarts-legacy': 'hogwarts-legacy.jpg',
  'gta-5': 'gta-5.jpg',
  'gta-6': 'gta-6.jpg',
  'fc-27': 'fc-27.jpg',
  'red-dead-redemption-2': 'red-dead-redemption-2.jpg',
  'valorant-coins': 'valorant-coins.jpg',
  'fortnite-vbucks': 'fortnite-vbucks.png',
  'fc-coins': 'fc-coins.webp',
};

/** Prefer bundled covers so product cards do not depend on third-party image hosts. */
export function getGameCover(game: Pick<Game, 'slug' | 'image'>): string | null {
  const localCover = game.slug && localCovers[game.slug];
  if (localCover) return `/images/covers/${localCover}`;
  if (!game.image) return null;
  return game.image.startsWith('http') ? game.image : `/assets/images/${game.image}`;
}
