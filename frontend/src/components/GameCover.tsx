import React, { useState } from 'react';
import { Game } from '../types';
import { GameArtwork } from './GameArtwork';
import { getGameCover } from '../lib/gameCover';

interface GameCoverProps {
  game: Pick<Game, 'slug' | 'image' | 'title'> & Partial<Pick<Game, 'category_name' | 'publisher'>>;
  className?: string;
  alt?: string;
}

/** Render a local or catalog cover and fall back to the branded illustration on load errors. */
export const GameCover: React.FC<GameCoverProps> = ({ game, className = '', alt }) => {
  const [failed, setFailed] = useState(false);
  const src = getGameCover(game);

  if (!src || failed) return <GameArtwork game={game as Game} className={className} />;

  return (
    <img
      src={src}
      alt={alt ?? game.title}
      loading="lazy"
      decoding="async"
      onError={() => setFailed(true)}
      className={`h-full w-full object-cover ${className}`}
    />
  );
};
